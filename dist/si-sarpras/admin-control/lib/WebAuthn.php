<?php

declare(strict_types=1);

namespace AdminControl;

use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;
use Symfony\Component\Serializer\SerializerInterface;
use Webauthn\AttestationStatement\AttestationStatementSupportManager;
use Webauthn\AuthenticatorAssertionResponse;
use Webauthn\AuthenticatorAssertionResponseValidator;
use Webauthn\AuthenticatorAttestationResponse;
use Webauthn\AuthenticatorAttestationResponseValidator;
use Webauthn\CeremonyStep\CeremonyStepManagerFactory;
use Webauthn\Denormalizer\WebauthnSerializerFactory;
use Webauthn\Exception\CounterException;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialDescriptor;
use Webauthn\PublicKeyCredentialParameters;
use Webauthn\PublicKeyCredentialRequestOptions;
use Webauthn\PublicKeyCredentialRpEntity;
use Webauthn\PublicKeyCredentialSource;
use Webauthn\PublicKeyCredentialUserEntity;

/** Adapter untuk web-auth/webauthn-lib 5.2.4 yang sudah ada di vendor aplikasi. */
final class WebAuthn
{
    private SerializerInterface $serializer;
    private AuthenticatorAttestationResponseValidator $attestationValidator;
    private AuthenticatorAssertionResponseValidator $assertionValidator;

    public function __construct(private array $config, private Store $store)
    {
        $this->serializer = (new WebauthnSerializerFactory(
            AttestationStatementSupportManager::create()
        ))->create();

        $factory = new CeremonyStepManagerFactory();
        $factory->setAllowedOrigins([(string) $config['origin']], false);

        $this->attestationValidator = AuthenticatorAttestationResponseValidator::create($factory->creationCeremony());
        $this->assertionValidator = AuthenticatorAssertionResponseValidator::create($factory->requestCeremony());
    }

    /** @return array<string,mixed> */
    public function creationOptions(string $userHandleHex, bool $excludeExisting = true): array
    {
        $options = PublicKeyCredentialCreationOptions::create(
            PublicKeyCredentialRpEntity::create((string) $this->config['rp_name'], (string) $this->config['rp_id']),
            PublicKeyCredentialUserEntity::create('admin', hex2bin($userHandleHex) ?: random_bytes(16), 'Administrator'),
            random_bytes(32),
            [
                PublicKeyCredentialParameters::createPk(-7),
                PublicKeyCredentialParameters::createPk(-257),
            ],
            attestation: PublicKeyCredentialCreationOptions::ATTESTATION_CONVEYANCE_PREFERENCE_NONE,
            excludeCredentials: $excludeExisting ? $this->descriptors() : [],
            timeout: 60000
        );

        return [
            'json' => $this->serialize($options),
            'expires_at' => time() + (int) ($this->config['challenge_ttl'] ?? 180),
            'purpose' => 'enroll',
        ];
    }

    /** @return array<string,mixed> */
    public function requestOptions(bool $stepUp = false): array
    {
        $options = PublicKeyCredentialRequestOptions::create(
            random_bytes(32),
            (string) $this->config['rp_id'],
            $this->descriptors(),
            PublicKeyCredentialRequestOptions::USER_VERIFICATION_REQUIREMENT_REQUIRED,
            60000
        );

        return [
            'json' => $this->serialize($options),
            'expires_at' => time() + (int) ($this->config['challenge_ttl'] ?? 180),
            'purpose' => $stepUp ? 'stepup' : 'auth',
        ];
    }

    /** @return array<string,mixed> */
    public function verifyCreation(string $credentialJson, string $optionsJson, string $deviceName): array
    {
        $options = $this->serializer->deserialize($optionsJson, PublicKeyCredentialCreationOptions::class, 'json');
        $credential = $this->serializer->deserialize($credentialJson, PublicKeyCredential::class, 'json');

        if (!$credential->response instanceof AuthenticatorAttestationResponse) {
            throw new \RuntimeException('Respons registrasi bukan AuthenticatorAttestationResponse.');
        }

        $source = $this->attestationValidator->check(
            $credential->response,
            $options,
            (string) $this->config['rp_id']
        );

        $id = self::b64url($source->publicKeyCredentialId);
        if ($this->find($id) !== null) {
            throw new \RuntimeException('Credential sudah terdaftar.');
        }

        $entry = [
            'id' => $id,
            'name' => Audit::safe($deviceName, 80) !== '' ? Audit::safe($deviceName, 80) : 'Perangkat',
            'registered_at' => gmdate('c'),
            'last_auth_at' => null,
            'revoked' => false,
            'source' => $this->serializer->serialize($source, 'json'),
        ];

        $this->store->update('credentials.json', static function (array $state) use ($entry): array {
            $credentials = $state['credentials'] ?? [];
            $credentials[] = $entry;
            $state['credentials'] = $credentials;
            return $state;
        }, ['credentials' => []]);

        return $entry;
    }

    /** @return array<string,mixed> */
    public function verifyAssertion(string $credentialJson, string $optionsJson): array
    {
        $options = $this->serializer->deserialize($optionsJson, PublicKeyCredentialRequestOptions::class, 'json');
        $credential = $this->serializer->deserialize($credentialJson, PublicKeyCredential::class, 'json');

        if (!$credential->response instanceof AuthenticatorAssertionResponse) {
            throw new \RuntimeException('Respons autentikasi bukan AuthenticatorAssertionResponse.');
        }

        $matches = [];
        foreach ($this->all() as $entry) {
            $source = $this->source($entry);
            if (hash_equals($source->publicKeyCredentialId, $credential->rawId)) {
                $matches[] = ['entry' => $entry, 'source' => $source];
            }
        }

        if (count($matches) !== 1) {
            throw new \RuntimeException('Credential tidak dikenal atau ambigu.');
        }

        $entry = $matches[0]['entry'];
        $source = $matches[0]['source'];
        if (($entry['revoked'] ?? false) === true) {
            throw new \RuntimeException('Perangkat telah dicabut.');
        }

        try {
            $updated = $this->assertionValidator->check(
                $source,
                $credential->response,
                $options,
                (string) $this->config['rp_id'],
                $source->userHandle
            );
        } catch (CounterException $exception) {
            // Counter mundur = indikasi replay/cloning. Cabut kredensial ini.
            $this->revoke((string) $entry['id']);
            throw $exception;
        }

        $serializer = $this->serializer;
        $this->store->update('credentials.json', static function (array $state) use ($updated, $serializer): array {
            $credentials = $state['credentials'] ?? [];
            foreach ($credentials as $index => $item) {
                $existing = $item['source'] ?? '';
                if (is_string($existing) && $existing !== '' && self::sameSource($existing, $updated)) {
                    $credentials[$index]['source'] = $serializer->serialize(
                        $updated,
                        'json',
                        [\Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer::SKIP_NULL_VALUES => true]
                    );
                    $credentials[$index]['last_auth_at'] = gmdate('c');
                }
            }
            $state['credentials'] = $credentials;
            return $state;
        }, ['credentials' => []]);

        $fresh = $this->find((string) $entry['id']) ?? $entry;
        return $fresh;
    }

    /** @return array<string,mixed>|null */
    public function find(string $id): ?array
    {
        foreach ($this->all() as $entry) {
            if (hash_equals((string) ($entry['id'] ?? ''), $id)) {
                return $entry;
            }
        }
        return null;
    }

    /** @return array<int,array<string,mixed>> */
    public function all(): array
    {
        $credentials = $this->store->read('credentials.json', ['credentials' => []])['credentials'] ?? [];
        return is_array($credentials) ? $credentials : [];
    }

    public function revoke(string $id): bool
    {
        $found = false;
        $this->store->update('credentials.json', static function (array $state) use ($id, &$found): array {
            foreach ($state['credentials'] ?? [] as $index => $entry) {
                if (hash_equals((string) ($entry['id'] ?? ''), $id)) {
                    $state['credentials'][$index]['revoked'] = true;
                    $found = true;
                }
            }
            return $state;
        }, ['credentials' => []]);

        return $found;
    }

    public function source(array $entry): PublicKeyCredentialSource
    {
        $json = $entry['source'] ?? '';
        if (!is_string($json) || $json === '') {
            throw new \RuntimeException('Data credential rusak.');
        }

        $source = $this->serializer->deserialize($json, PublicKeyCredentialSource::class, 'json');
        if (!$source instanceof PublicKeyCredentialSource) {
            throw new \RuntimeException('Credential tidak dapat dibaca.');
        }

        return $source;
    }

    public function serialize(object $value): string
    {
        return $this->serializer->serialize($value, 'json', [AbstractObjectNormalizer::SKIP_NULL_VALUES => true]);
    }

    private static function sameSource(string $json, PublicKeyCredentialSource $source): bool
    {
        $decoded = json_decode($json, true);
        $id = is_array($decoded) ? ($decoded['publicKeyCredentialId'] ?? null) : null;
        return is_string($id) && hash_equals(self::b64url($source->publicKeyCredentialId), $id);
    }

    /** @return array<int,PublicKeyCredentialDescriptor> */
    private function descriptors(): array
    {
        $descriptors = [];
        foreach ($this->all() as $entry) {
            if (($entry['revoked'] ?? false) === true) {
                continue;
            }
            $source = $this->source($entry);
            $descriptors[] = PublicKeyCredentialDescriptor::create(
                'public-key',
                $source->publicKeyCredentialId,
                $source->transports
            );
        }

        return $descriptors;
    }

    public static function b64url(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }

    public static function unb64url(string $value): string
    {
        $remainder = strlen($value) % 4;
        $padding = $remainder === 0 ? '' : str_repeat('=', 4 - $remainder);
        $decoded = base64_decode(strtr($value, '-_', '+/').$padding, true);
        return $decoded === false ? '' : $decoded;
    }

    public static function validChallengeState(?array $state, string $purpose): bool
    {
        return is_array($state)
            && ($state['purpose'] ?? '') === $purpose
            && isset($state['expires_at'])
            && (int) $state['expires_at'] >= time()
            && isset($state['json'])
            && is_string($state['json'])
            && $state['json'] !== '';
    }
}
