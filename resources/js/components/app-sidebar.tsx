import {
    LogoutOutlined,
    MenuFoldOutlined,
    MenuUnfoldOutlined,
    SettingOutlined,
    SwapOutlined,
} from '@ant-design/icons';
import { Link, router, usePage } from '@inertiajs/react';
import { Avatar, Dropdown, Layout, Menu, Tooltip } from 'antd';
import type { MenuProps } from 'antd';
import {
    Boxes,
    CalendarCheck,
    ClipboardList,
    DoorOpen,
    FileBarChart,
    FileSpreadsheet,
    LayoutGrid,
    MapPin,
    ScrollText,
    ShieldCheck,
    ShoppingCart,
    Tags,
    Trash2,
    UserCheck,
    Users,
    Waypoints,
    Wrench,
} from 'lucide-react';
import { index as permissionIndex } from '@/actions/App/Http/Controllers/Admin/PermissionController';
import { index as roleIndex } from '@/actions/App/Http/Controllers/Admin/RoleController';
import { index as userIndex } from '@/actions/App/Http/Controllers/Admin/UserController';
import { edit as approvalFlowEdit } from '@/actions/App/Http/Controllers/Sarpras/ApprovalFlowController';
import { index as assetIndex } from '@/actions/App/Http/Controllers/Sarpras/AssetController';
import { index as auditLogIndex } from '@/actions/App/Http/Controllers/Sarpras/AuditLogController';
import { index as categoryIndex } from '@/actions/App/Http/Controllers/Sarpras/CategoryController';
import { index as disposalIndex } from '@/actions/App/Http/Controllers/Sarpras/DisposalController';
import { index as loanIndex } from '@/actions/App/Http/Controllers/Sarpras/LoanRequestController';
import { index as locationIndex } from '@/actions/App/Http/Controllers/Sarpras/LocationController';
import { index as maintenanceReportIndex } from '@/actions/App/Http/Controllers/Sarpras/MaintenanceReportController';
import { index as maintenanceScheduleIndex } from '@/actions/App/Http/Controllers/Sarpras/MaintenanceScheduleController';
import { index as procurementIndex } from '@/actions/App/Http/Controllers/Sarpras/ProcurementController';
import {
    assets as reportAssetsIndex,
    governance as reportGovernanceIndex,
    loans as reportLoansIndex,
    maintenance as reportMaintenanceIndex,
} from '@/actions/App/Http/Controllers/Sarpras/ReportController';
import { index as roomIndex } from '@/actions/App/Http/Controllers/Sarpras/RoomController';
import AppLogoIcon from '@/components/app-logo-icon';
import { useAppearance } from '@/hooks/use-appearance';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useInitials } from '@/hooks/use-initials';
import { dashboard } from '@/routes';
import { logout } from '@/routes';
import { edit as profileEdit } from '@/routes/profile';

const { Sider } = Layout;

type AppSidebarProps = {
    collapsed: boolean;
    onCollapse: (value: boolean) => void;
    isMobile?: boolean;
};

export function AppSidebar({
    collapsed,
    onCollapse,
    isMobile,
}: AppSidebarProps) {
    const page = usePage();
    const user = page.props.auth.user as any;
    const currentTeam = page.props.currentTeam as any;
    const teams = (page.props.teams ?? []) as any[];
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const getInitials = useInitials();
    const dashboardUrl = dashboard();
    const { resolvedAppearance } = useAppearance();
    const isDark = resolvedAppearance === 'dark';

    const isAdmin = user?.can_access_admin;
    const canViewAssets = (user?.permissions ?? []).includes('asset.view');
    const canViewCategories = (user?.permissions ?? []).includes(
        'category.view',
    );
    const canViewLocations = (user?.permissions ?? []).includes(
        'location.view',
    );
    const canViewLoans = (user?.permissions ?? []).includes('loan.view');
    const canViewRooms = (user?.permissions ?? []).includes('room.view');
    const canViewMaintenanceReports = (user?.permissions ?? []).includes(
        'maintenance-report.view',
    );
    const canViewMaintenanceSchedules = (user?.permissions ?? []).includes(
        'maintenance-schedule.view',
    );
    const canViewProcurements = (user?.permissions ?? []).includes(
        'procurement.view',
    );
    const canViewDisposals = (user?.permissions ?? []).includes(
        'disposal.view',
    );
    const canEditApprovalFlow = (user?.permissions ?? []).includes(
        'approval-flow.edit',
    );
    const canViewAuditLogs = (user?.permissions ?? []).includes(
        'audit-log.view',
    );
    const canViewReports = (user?.permissions ?? []).includes('report.view');

    const getActiveKey = () => {
        if (isCurrentOrParentUrl(dashboardUrl)) {
            return 'dashboard';
        }

        if (isCurrentOrParentUrl(assetIndex().url)) {
            return 'assets';
        }

        if (isCurrentOrParentUrl(categoryIndex().url)) {
            return 'categories';
        }

        if (isCurrentOrParentUrl(locationIndex().url)) {
            return 'locations';
        }

        if (isCurrentOrParentUrl(loanIndex().url)) {
            return 'loans';
        }

        if (isCurrentOrParentUrl(maintenanceReportIndex().url)) {
            return 'maintenance-reports';
        }

        if (isCurrentOrParentUrl(maintenanceScheduleIndex().url)) {
            return 'maintenance-schedules';
        }

        if (isCurrentOrParentUrl(procurementIndex().url)) {
            return 'procurements';
        }

        if (isCurrentOrParentUrl(disposalIndex().url)) {
            return 'disposals';
        }

        if (isCurrentOrParentUrl(roomIndex().url)) {
            return 'rooms';
        }

        if (isCurrentOrParentUrl(approvalFlowEdit().url)) {
            return 'approval-flow';
        }

        if (canViewAuditLogs && isCurrentOrParentUrl(auditLogIndex().url)) {
            return 'audit-logs';
        }

        if (canViewReports && isCurrentOrParentUrl(reportLoansIndex().url)) {
            return 'report-loans';
        }

        if (
            canViewReports &&
            isCurrentOrParentUrl(reportMaintenanceIndex().url)
        ) {
            return 'report-maintenance';
        }

        if (
            canViewReports &&
            isCurrentOrParentUrl(reportGovernanceIndex().url)
        ) {
            return 'report-governance';
        }

        if (canViewReports && isCurrentOrParentUrl(reportAssetsIndex().url)) {
            return 'report-assets';
        }

        if (isAdmin) {
            if (isCurrentOrParentUrl(userIndex().url)) {
                return 'users';
            }

            if (isCurrentOrParentUrl(roleIndex().url)) {
                return 'roles';
            }

            if (isCurrentOrParentUrl(permissionIndex().url)) {
                return 'permissions';
            }
        }

        return 'dashboard';
    };

    const mainItems: MenuProps['items'] = [
        {
            key: 'dashboard',
            icon: <LayoutGrid size={16} />,
            label: (
                <Link href={dashboardUrl} prefetch>
                    Dashboard
                </Link>
            ),
        },
    ];

    const sarprasItems: MenuProps['items'] = [
        canViewProcurements && {
            key: 'procurement-group',
            type: 'group',
            label: (
                <span className="text-xs font-semibold tracking-widest uppercase opacity-50">
                    Pengadaan
                </span>
            ),
            children: [
                canViewProcurements && {
                    key: 'procurements',
                    icon: <ShoppingCart size={16} />,
                    label: (
                        <Link href={procurementIndex().url} prefetch>
                            Pengadaan
                        </Link>
                    ),
                },
            ].filter(Boolean) as MenuProps['items'],
        },
        (canViewAssets ||
            canViewLoans ||
            canViewMaintenanceReports ||
            canViewMaintenanceSchedules) && {
            key: 'utilization-group',
            type: 'group',
            label: (
                <span className="text-xs font-semibold tracking-widest uppercase opacity-50">
                    Pemanfaatan
                </span>
            ),
            children: [
                canViewAssets && {
                    key: 'assets',
                    icon: <Boxes size={16} />,
                    label: (
                        <Link href={assetIndex().url} prefetch>
                            Data Aset
                        </Link>
                    ),
                },
                canViewLoans && {
                    key: 'loans',
                    icon: <ClipboardList size={16} />,
                    label: (
                        <Link href={loanIndex().url} prefetch>
                            Peminjaman
                        </Link>
                    ),
                },
                canViewMaintenanceReports && {
                    key: 'maintenance-reports',
                    icon: <Wrench size={16} />,
                    label: (
                        <Link href={maintenanceReportIndex().url} prefetch>
                            Laporan Kerusakan
                        </Link>
                    ),
                },
                canViewMaintenanceSchedules && {
                    key: 'maintenance-schedules',
                    icon: <CalendarCheck size={16} />,
                    label: (
                        <Link href={maintenanceScheduleIndex().url} prefetch>
                            Jadwal Pemeliharaan
                        </Link>
                    ),
                },
            ].filter(Boolean) as MenuProps['items'],
        },
        canViewDisposals && {
            key: 'disposal-group',
            type: 'group',
            label: (
                <span className="text-xs font-semibold tracking-widest uppercase opacity-50">
                    Penghapusan
                </span>
            ),
            children: [
                canViewDisposals && {
                    key: 'disposals',
                    icon: <Trash2 size={16} />,
                    label: (
                        <Link href={disposalIndex().url} prefetch>
                            Penghapusan Aset
                        </Link>
                    ),
                },
            ].filter(Boolean) as MenuProps['items'],
        },
        (canViewCategories || canViewLocations || canViewRooms) && {
            key: 'master-data-group',
            type: 'group',
            label: (
                <span className="text-xs font-semibold tracking-widest uppercase opacity-50">
                    Master Data
                </span>
            ),
            children: [
                canViewCategories && {
                    key: 'categories',
                    icon: <Tags size={16} />,
                    label: (
                        <Link href={categoryIndex().url} prefetch>
                            Kategori
                        </Link>
                    ),
                },
                canViewLocations && {
                    key: 'locations',
                    icon: <MapPin size={16} />,
                    label: (
                        <Link href={locationIndex().url} prefetch>
                            Lokasi
                        </Link>
                    ),
                },
                canViewRooms && {
                    key: 'rooms',
                    icon: <DoorOpen size={16} />,
                    label: (
                        <Link href={roomIndex().url} prefetch>
                            Ruangan
                        </Link>
                    ),
                },
            ].filter(Boolean) as MenuProps['items'],
        },
        canViewReports && {
            key: 'report-group',
            type: 'group',
            label: (
                <span className="text-xs font-semibold tracking-widest uppercase opacity-50">
                    Laporan
                </span>
            ),
            children: [
                {
                    key: 'report-assets',
                    icon: <FileSpreadsheet size={16} />,
                    label: (
                        <Link href={reportAssetsIndex().url} prefetch>
                            Laporan Aset
                        </Link>
                    ),
                },
                {
                    key: 'report-loans',
                    icon: <ClipboardList size={16} />,
                    label: (
                        <Link href={reportLoansIndex().url} prefetch>
                            Riwayat Peminjaman
                        </Link>
                    ),
                },
                {
                    key: 'report-maintenance',
                    icon: <Wrench size={16} />,
                    label: (
                        <Link href={reportMaintenanceIndex().url} prefetch>
                            Rekap Kerusakan
                        </Link>
                    ),
                },
                {
                    key: 'report-governance',
                    icon: <FileBarChart size={16} />,
                    label: (
                        <Link href={reportGovernanceIndex().url} prefetch>
                            Pengadaan & Penghapusan
                        </Link>
                    ),
                },
            ],
        },
        (canEditApprovalFlow || canViewAuditLogs) && {
            key: 'config-audit-group',
            type: 'group',
            label: (
                <span className="text-xs font-semibold tracking-widest uppercase opacity-50">
                    Pengaturan & Audit
                </span>
            ),
            children: [
                canEditApprovalFlow && {
                    key: 'approval-flow',
                    icon: <Waypoints size={16} />,
                    label: (
                        <Link href={approvalFlowEdit().url} prefetch>
                            Alur Persetujuan
                        </Link>
                    ),
                },
                canViewAuditLogs && {
                    key: 'audit-logs',
                    icon: <ScrollText size={16} />,
                    label: (
                        <Link href={auditLogIndex().url} prefetch>
                            Audit Log
                        </Link>
                    ),
                },
            ].filter(Boolean) as MenuProps['items'],
        },
    ].filter(Boolean) as NonNullable<MenuProps['items']>;

    const adminItems: MenuProps['items'] = isAdmin
        ? [
              {
                  key: 'platform-group',
                  type: 'group',
                  label: (
                      <span className="text-xs font-semibold tracking-widest uppercase opacity-50">
                          Platform
                      </span>
                  ),
                  children: [
                      {
                          key: 'users',
                          icon: <Users size={16} />,
                          label: (
                              <Link href={userIndex().url} prefetch>
                                  User Management
                              </Link>
                          ),
                      },
                      {
                          key: 'roles',
                          icon: <ShieldCheck size={16} />,
                          label: (
                              <Link href={roleIndex().url} prefetch>
                                  Role Management
                              </Link>
                          ),
                      },
                      {
                          key: 'permissions',
                          icon: <UserCheck size={16} />,
                          label: (
                              <Link href={permissionIndex().url} prefetch>
                                  Permissions
                              </Link>
                          ),
                      },
                  ],
              },
          ]
        : [];

    const userMenuItems: MenuProps['items'] = [
        {
            key: 'profile',
            icon: <SettingOutlined />,
            label: <Link href={profileEdit()}>Settings</Link>,
        },
        {
            key: 'divider',
            type: 'divider',
        },
        {
            key: 'logout',
            icon: <LogoutOutlined />,
            danger: true,
            label: 'Log out',
            onClick: () => router.visit(logout()),
        },
    ];

    const teamMenuItems: MenuProps['items'] = [
        ...teams.map((team: any) => ({
            key: `team-${team.id}`,
            label: team.name,
            icon:
                currentTeam?.id === team.id ? (
                    <span className="inline-block h-2 w-2 rounded-full bg-indigo-500" />
                ) : (
                    <span className="inline-block h-2 w-2 rounded-full border border-gray-300 bg-transparent" />
                ),
        })),
    ];

    const sidebarBg = isDark
        ? 'linear-gradient(180deg, #13131f 0%, #16162a 100%)'
        : 'linear-gradient(180deg, #ffffff 0%, #fafafa 100%)';
    const borderColor = isDark ? '#2e2e42' : '#e5e7ef';
    const textColor = isDark ? '#94a3b8' : '#64748b';

    return (
        <Sider
            collapsible
            collapsed={collapsed}
            onCollapse={onCollapse}
            trigger={null}
            width={240}
            collapsedWidth={64}
            style={{
                background: sidebarBg,
                borderRight: `1px solid ${borderColor}`,
                overflow: 'hidden',
                position: isMobile ? 'relative' : 'fixed',
                left: 0,
                top: 0,
                bottom: 0,
                zIndex: 100,
                height: isMobile ? '100vh' : 'auto',
                transition: 'width 0.2s cubic-bezier(0.4, 0, 0.2, 1)',
            }}
        >
            <div className="flex h-full w-full flex-col">
                {/* Logo / Brand */}
                <div
                    className="flex items-center px-4 transition-all duration-200"
                    style={{
                        height: 64,
                        borderBottom: `1px solid ${borderColor}`,
                        justifyContent: collapsed ? 'center' : 'space-between',
                    }}
                >
                    <Link
                        href={dashboardUrl}
                        prefetch
                        className="flex min-w-0 items-center gap-2.5 no-underline"
                    >
                        <AppLogoIcon className="size-[34px] shrink-0" />
                        {!collapsed && (
                            <div className="min-w-0">
                                <div
                                    className="truncate text-sm leading-tight font-bold"
                                    style={{
                                        color: isDark ? '#e2e8f0' : '#1e293b',
                                    }}
                                >
                                    SI-Sarpras
                                </div>
                                <div
                                    className="text-xs leading-tight"
                                    style={{ color: textColor }}
                                >
                                    Sarana Prasarana
                                </div>
                            </div>
                        )}
                    </Link>
                    {!collapsed && (
                        <button
                            onClick={() => onCollapse(true)}
                            className="flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg border-0 bg-transparent transition-colors"
                            style={{ color: textColor }}
                        >
                            <MenuFoldOutlined style={{ fontSize: 14 }} />
                        </button>
                    )}
                </div>

                {/* Navigation Menu */}
                <div
                    className="flex-1 overflow-x-hidden overflow-y-auto py-3"
                    style={{ scrollbarWidth: 'none' }}
                >
                    <Menu
                        mode="inline"
                        selectedKeys={[getActiveKey()]}
                        inlineCollapsed={collapsed}
                        items={mainItems}
                        style={{
                            background: 'transparent',
                            border: 'none',
                            fontSize: 13,
                        }}
                    />
                    {sarprasItems.length > 0 && (
                        <Menu
                            mode="inline"
                            selectedKeys={[getActiveKey()]}
                            inlineCollapsed={collapsed}
                            items={sarprasItems}
                            style={{
                                background: 'transparent',
                                border: 'none',
                                fontSize: 13,
                            }}
                        />
                    )}
                    {isAdmin && (
                        <Menu
                            mode="inline"
                            selectedKeys={[getActiveKey()]}
                            inlineCollapsed={collapsed}
                            items={adminItems}
                            style={{
                                background: 'transparent',
                                border: 'none',
                                fontSize: 13,
                            }}
                        />
                    )}
                </div>

                {/* Team Switcher */}
                {!collapsed && currentTeam && (
                    <div
                        className="mt-auto px-3 py-2"
                        style={{ borderTop: `1px solid ${borderColor}` }}
                    >
                        <Dropdown
                            menu={{ items: teamMenuItems }}
                            trigger={['click']}
                            placement="topLeft"
                        >
                            <button
                                className="flex w-full cursor-pointer items-center gap-2 rounded-xl border-0 bg-transparent px-3 py-2 transition-colors"
                                style={{
                                    background: isDark
                                        ? 'rgba(255,255,255,0.04)'
                                        : 'rgba(99,102,241,0.05)',
                                    color: isDark ? '#94a3b8' : '#64748b',
                                }}
                            >
                                <div
                                    className="flex h-6 w-6 flex-shrink-0 items-center justify-center rounded-md text-xs font-bold text-white"
                                    style={{
                                        background:
                                            'linear-gradient(135deg, #6366f1, #8b5cf6)',
                                    }}
                                >
                                    {currentTeam.name.charAt(0).toUpperCase()}
                                </div>
                                <div className="min-w-0 flex-1 text-left">
                                    <div
                                        className="truncate text-xs font-medium"
                                        style={{
                                            color: isDark
                                                ? '#e2e8f0'
                                                : '#1e293b',
                                        }}
                                    >
                                        {currentTeam.name}
                                    </div>
                                    <div className="text-xs opacity-60">
                                        Switch team
                                    </div>
                                </div>
                                <SwapOutlined style={{ fontSize: 12 }} />
                            </button>
                        </Dropdown>
                    </div>
                )}

                {/* User Profile */}
                <div
                    className={
                        !collapsed && !currentTeam
                            ? 'mt-auto px-3 py-3'
                            : 'px-3 py-3'
                    }
                    style={{ borderTop: `1px solid ${borderColor}` }}
                >
                    <Dropdown
                        menu={{ items: userMenuItems }}
                        trigger={['click']}
                        placement="topLeft"
                    >
                        <button
                            className="group flex w-full cursor-pointer items-center gap-3 rounded-xl border-0 bg-transparent px-2 py-2 transition-all"
                            style={{
                                justifyContent: collapsed
                                    ? 'center'
                                    : 'flex-start',
                            }}
                        >
                            <Avatar
                                src={user.avatar || undefined}
                                size={32}
                                style={{
                                    background:
                                        'linear-gradient(135deg, #6366f1, #8b5cf6)',
                                    fontSize: 12,
                                    fontWeight: 600,
                                    flexShrink: 0,
                                    boxShadow: '0 2px 8px rgba(99,102,241,0.3)',
                                }}
                            >
                                {!user.avatar && getInitials(user.name)}
                            </Avatar>
                            {!collapsed && (
                                <div className="min-w-0 flex-1 text-left">
                                    <div
                                        className="truncate text-xs font-semibold"
                                        style={{
                                            color: isDark
                                                ? '#e2e8f0'
                                                : '#1e293b',
                                        }}
                                    >
                                        {user.name}
                                    </div>
                                    <div
                                        className="truncate text-xs opacity-60"
                                        style={{ color: textColor }}
                                    >
                                        {user.email}
                                    </div>
                                </div>
                            )}
                        </button>
                    </Dropdown>
                </div>

                {/* Collapse Toggle (when expanded — show at bottom) */}
                {collapsed && (
                    <Tooltip title="Expand Sidebar" placement="right">
                        <button
                            onClick={() => onCollapse(false)}
                            className="mt-auto flex w-full cursor-pointer items-center justify-center border-0 bg-transparent py-3 transition-colors"
                            style={{
                                borderTop: `1px solid ${borderColor}`,
                                color: textColor,
                            }}
                        >
                            <MenuUnfoldOutlined style={{ fontSize: 16 }} />
                        </button>
                    </Tooltip>
                )}
            </div>
        </Sider>
    );
}
