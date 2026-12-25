import React, { useState } from 'react';
import {
  Search,
  Bell,
  SlidersHorizontal,
  ChevronLeft,
  ChevronDown,
  ChevronRight,
  LogOut,
  User,
  Clock,
  Users,
  Layers,
  LayoutDashboard,
  X,
  Package,
  Truck,
  CheckCircle2,
  ShieldCheck,
  ShieldAlert,
  ShoppingCart,
  Calendar,
  FileCheck,
  FileText,
  Sparkles,
  FileSpreadsheet,
  PencilRuler,
} from 'lucide-react';
import { CompanyLogo } from './CompanyLogo';
import type { UserData } from '../services/authApi';
import { canAccessMobileTab } from '../utils/tabPermissions';

interface HeaderBarProps {
  title?: string;
  showBack?: boolean;
  onBack?: () => void;
  searchQuery?: string;
  onSearchChange?: (query: string) => void;
  onOpenFilter?: () => void;
  activeFilterCount?: number;
  onSync?: () => void;
  isSyncing?: boolean;
  currentUser?: string;
  onLogout?: () => void;
  onNotificationClick?: () => void;
  onMarkAttendance?: () => void;
  onOpenProfile?: () => void;
  clockInStatus?: {
    isClockedIn: boolean;
    clockInTime?: string;
    isPending?: boolean;
  };
  activeTab: string;
  onChangeTab: (tab: any) => void;
  activeSectionKey?: string;
  onSelectSection?: (sectionKey: string) => void;
  canViewClients?: boolean;
  canAccessBom3?: boolean;
  userData?: UserData | null;
}

export const HeaderBar: React.FC<HeaderBarProps> = ({
  title = 'CRM',
  showBack = false,
  onBack,
  searchQuery,
  onSearchChange,
  onOpenFilter,
  activeFilterCount = 0,
  currentUser,
  onLogout,
  onNotificationClick,
  onMarkAttendance,
  onOpenProfile,
  clockInStatus,
  activeTab,
  onChangeTab,
  activeSectionKey,
  onSelectSection,
  canViewClients = true,
  canAccessBom3 = false,
  userData = null,
}) => {
  const [isMoreOpen, setIsMoreOpen] = useState(false);

  const moreSections = [
    {
      key: 'jobOrders',
      title: 'Job Orders',
      desc: 'All Job Orders with Client & Vendor filters',
      icon: FileText,
      color: 'bg-orange-500/10 text-orange-400 border-orange-500/30',
    },
    {
      key: 'escalation',
      title: 'Escalation',
      desc: 'Client issue logs & tickets tracker',
      icon: ShieldAlert,
      color: 'bg-rose-500/10 text-rose-400 border-rose-500/30',
    },
    {
      key: 'dispatch',
      title: 'Modular Dispatch',
      desc: 'Logistics & Dispatch tracking',
      icon: Truck,
      color: 'bg-sky-500/10 text-sky-400 border-sky-500/30',
    },
    {
      key: 'bom3Dispatch',
      title: 'BOM 3 Dispatch',
      desc: 'Factory verify, Field check & Short material',
      icon: Package,
      color: 'bg-blue-500/10 text-blue-400 border-blue-500/30',
    },
    {
      key: 'bom',
      title: 'BOM',
      desc: 'Bill of Materials & Tree',
      icon: Package,
      color: 'bg-amber-500/10 text-amber-400 border-amber-500/30',
    },
    {
      key: 'mom',
      title: 'MoM / Checklist',
      desc: 'Minutes of Meeting & Checklist documents',
      icon: FileSpreadsheet,
      color: 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30',
    },
    {
      key: 'civilDrawing',
      title: 'Civil Drawing',
      desc: 'Civil design drawings & files',
      icon: PencilRuler,
      color: 'bg-cyan-500/10 text-cyan-400 border-cyan-500/30',
    },
    {
      key: 'looseFurniture',
      title: 'Loose Furniture',
      desc: 'Custom furniture items & status',
      icon: Sparkles,
      color: 'bg-indigo-500/10 text-indigo-400 border-indigo-500/30',
    },
    {
      key: 'qcDesign',
      title: 'QC Design',
      desc: 'Quality control checklist files',
      icon: CheckCircle2,
      color: 'bg-orange-500/10 text-orange-400 border-orange-500/30',
    },
    {
      key: 'finalValidation',
      title: 'Final Production Drawing',
      desc: 'Site validation drawings & files',
      icon: ShieldCheck,
      color: 'bg-teal-500/10 text-teal-400 border-teal-500/30',
    },
    {
      key: 'onSitePurchaseWithItem',
      title: 'On Site Purchase Request',
      desc: 'On-site item purchase requests & receiving logs',
      icon: ShoppingCart,
      color: 'bg-rose-500/10 text-rose-400 border-rose-500/30',
    },
    {
      key: 'executionTimeline',
      title: 'Execution Timeline',
      desc: 'Site progress milestones & dates',
      icon: Calendar,
      color: 'bg-purple-500/10 text-purple-400 border-purple-500/30',
    },
    {
      key: 'handover',
      title: 'Handover',
      desc: 'Final client site handover checklist',
      icon: FileCheck,
      color: 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30',
    },
  ];

  const visibleMoreSections = moreSections.filter(
    (sec) => canAccessMobileTab(userData, sec.key) || (sec.key === 'bom3Dispatch' && canAccessBom3)
  );

  const handleMoreItemClick = (key: string) => {
    setIsMoreOpen(false);
    if (key === 'escalation') {
      onChangeTab('escalation');
    } else if (key === 'dispatch') {
      onChangeTab('dispatch');
    } else if (key === 'jobOrders') {
      onChangeTab('jobOrders');
    } else if (onSelectSection) {
      onSelectSection(key);
    }
  };

  const isMoreActive =
    isMoreOpen ||
    activeTab === 'escalation' ||
    activeTab === 'dispatch' ||
    activeTab === 'jobOrders' ||
    (activeTab === 'checklist' && !!activeSectionKey && activeSectionKey !== 'menu');

  return (
    <>
      <header
        className="bg-zinc-950 text-white border-b border-zinc-800 sticky top-0 z-30 shadow-md"
        style={{
          paddingTop: 'env(safe-area-inset-top, 0px)',
        }}
      >
        {/* Row 1: Top Brand & Quick Utility Actions */}
        <div className="px-2.5 sm:px-3.5 py-2 flex items-center justify-between gap-1.5 sm:gap-2">
          <div className="flex items-center space-x-1.5 sm:space-x-2 min-w-0">
            {showBack && onBack && (
              <button
                type="button"
                onClick={() => {
                  setIsMoreOpen(false);
                  onBack();
                }}
                className="min-w-[36px] min-h-[36px] sm:min-w-[38px] sm:min-h-[38px] rounded-lg bg-zinc-900 hover:bg-zinc-800 text-zinc-200 transition-colors cursor-pointer border border-zinc-800 flex items-center justify-center shrink-0"
                aria-label="Go back"
              >
                <ChevronLeft className="w-5 h-5 text-amber-400" />
              </button>
            )}

            <CompanyLogo className="h-8 shrink-0" variant="badge" />

            {title && (
              <div className="pl-1.5 sm:pl-2 border-l border-zinc-800 min-w-0">
                <h1 className="text-xs font-bold text-zinc-200 tracking-tight truncate">{title}</h1>
              </div>
            )}
          </div>

          <div className="flex items-center space-x-1 sm:space-x-1.5 shrink-0">
            {activeTab === 'dashboard' && onOpenFilter && (
              <button
                type="button"
                onClick={() => {
                  setIsMoreOpen(false);
                  onOpenFilter();
                }}
                className="min-w-[36px] min-h-[36px] sm:min-w-[38px] sm:min-h-[38px] p-1.5 sm:p-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-zinc-300 transition-colors cursor-pointer border border-zinc-800 relative flex items-center justify-center"
                title="Filter Clients"
                aria-label="Filter Clients"
              >
                <SlidersHorizontal className="w-4 h-4 text-amber-400" />
                {activeFilterCount > 0 && (
                  <span className="absolute -top-1 -right-1 bg-amber-400 text-zinc-950 text-[9px] w-4 h-4 rounded-full flex items-center justify-center font-extrabold">
                    {activeFilterCount}
                  </span>
                )}
              </button>
            )}

            {onMarkAttendance && (
              <button
                type="button"
                onClick={() => {
                  setIsMoreOpen(false);
                  onMarkAttendance();
                }}
                className={`min-w-[36px] min-h-[36px] sm:min-w-[38px] sm:min-h-[38px] px-2 sm:px-2.5 py-1.5 rounded-lg transition-colors cursor-pointer border relative flex items-center justify-center gap-1.5 ${
                  activeTab === 'attendance'
                    ? 'bg-amber-400 text-zinc-950 border-amber-300 font-extrabold shadow-xs'
                    : 'bg-zinc-900 hover:bg-zinc-800 text-zinc-200 border-zinc-800 font-semibold'
                }`}
                title="Attendance & Leaves"
                aria-label="Attendance & Leaves"
                aria-current={activeTab === 'attendance' ? 'page' : undefined}
              >
                <div className="relative shrink-0">
                  <Clock className={`w-4 h-4 ${activeTab === 'attendance' ? 'text-zinc-950' : 'text-amber-400'}`} />
                  {clockInStatus?.isClockedIn && activeTab !== 'attendance' && (
                    <span className="absolute -top-1 -right-1 w-2 h-2 rounded-full bg-emerald-400 ring-2 ring-zinc-900" />
                  )}
                  {clockInStatus?.isPending && activeTab !== 'attendance' && (
                    <span className="absolute -top-1 -right-1 w-2 h-2 rounded-full bg-amber-400 ring-2 ring-zinc-900" />
                  )}
                </div>
                <span className="text-[11px] hidden sm:inline">Attendance</span>
              </button>
            )}

            {onNotificationClick && (
              <button
                type="button"
                onClick={onNotificationClick}
                className="min-w-[38px] min-h-[38px] p-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-zinc-300 transition-colors cursor-pointer border border-zinc-800 relative flex items-center justify-center"
                title="Push Notifications"
                aria-label="Push Notifications"
              >
                <Bell className="w-4 h-4 text-zinc-300" />
                <span className="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-amber-400 ring-2 ring-zinc-950" />
              </button>
            )}

            {onOpenProfile && (
              <button
                type="button"
                onClick={() => {
                  setIsMoreOpen(false);
                  onOpenProfile();
                }}
                className="min-w-[38px] min-h-[38px] p-1 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-zinc-200 transition-colors cursor-pointer border border-zinc-800 flex items-center justify-center"
                title={`User Profile: ${currentUser || 'User'}`}
                aria-label={`User Profile: ${currentUser || 'User'}`}
              >
                <div className="w-6 h-6 rounded-md bg-gradient-to-br from-amber-400 to-amber-600 text-zinc-950 flex items-center justify-center font-bold text-xs shadow-xs">
                  {currentUser ? currentUser.charAt(0).toUpperCase() : <User className="w-3.5 h-3.5" />}
                </div>
              </button>
            )}

            {onLogout && (
              <button
                type="button"
                onClick={onLogout}
                className="min-w-[38px] min-h-[38px] p-2 rounded-lg bg-zinc-900 hover:bg-rose-950/40 text-zinc-300 hover:text-rose-400 transition-colors cursor-pointer border border-zinc-800 flex items-center justify-center"
                title="Logout"
                aria-label="Logout"
              >
                <LogOut className="w-4 h-4 text-rose-400" />
              </button>
            )}
          </div>
        </div>

        {/* Row 2: Primary Top Navigation (Dashboard, Clients, More) */}
        {canViewClients && (
          <nav
            aria-label="Primary"
            className="px-3 pb-2 pt-0.5 flex items-center gap-1.5 border-t border-zinc-900"
          >
            <button
              type="button"
              aria-current={activeTab === 'home' && !isMoreOpen ? 'page' : undefined}
              onClick={() => {
                setIsMoreOpen(false);
                onChangeTab('home');
              }}
              className={`flex-1 min-h-[38px] px-2 rounded-lg text-[11px] flex items-center justify-center space-x-1.5 transition-colors cursor-pointer ${
                activeTab === 'home' && !isMoreOpen
                  ? 'bg-amber-400 text-zinc-950 font-extrabold shadow-xs'
                  : 'bg-zinc-900 hover:bg-zinc-800 text-zinc-300 border border-zinc-800 font-semibold'
              }`}
            >
              <LayoutDashboard className="w-3.5 h-3.5 shrink-0" />
              <span className="truncate">Dashboard</span>
            </button>

            <button
              type="button"
              aria-current={activeTab === 'dashboard' && !isMoreOpen ? 'page' : undefined}
              onClick={() => {
                setIsMoreOpen(false);
                onChangeTab('dashboard');
              }}
              className={`flex-1 min-h-[38px] px-2 rounded-lg text-[11px] flex items-center justify-center space-x-1.5 transition-colors cursor-pointer ${
                activeTab === 'dashboard' && !isMoreOpen
                  ? 'bg-amber-400 text-zinc-950 font-extrabold shadow-xs'
                  : 'bg-zinc-900 hover:bg-zinc-800 text-zinc-300 border border-zinc-800 font-semibold'
              }`}
            >
              <Users className="w-3.5 h-3.5 shrink-0" />
              <span className="truncate">Clients</span>
            </button>

            <button
              type="button"
              aria-expanded={isMoreOpen}
              onClick={() => setIsMoreOpen((prev) => !prev)}
              className={`flex-1 min-h-[38px] px-2 rounded-lg text-[11px] flex items-center justify-center space-x-1 transition-colors cursor-pointer relative ${
                isMoreActive
                  ? 'bg-amber-400 text-zinc-950 font-extrabold shadow-xs'
                  : 'bg-zinc-900 hover:bg-zinc-800 text-zinc-300 border border-zinc-800 font-semibold'
              }`}
            >
              <Layers className="w-3.5 h-3.5 shrink-0" />
              <span className="truncate">More</span>
              <ChevronDown className={`w-3 h-3 shrink-0 transition-transform ${isMoreOpen ? 'rotate-180' : ''}`} />
            </button>
          </nav>
        )}

        {/* Row 3: Dashboard Search Input matching Screenshot 1 */}
        {activeTab === 'dashboard' && onSearchChange !== undefined && (
          <div className="px-3.5 pb-2.5 pt-0.5">
            <div className="relative flex items-center">
              <Search className="w-4 h-4 absolute left-3 text-zinc-400 pointer-events-none" />
              <input
                type="text"
                placeholder="Search Client ID, Name, Manager, Phase..."
                value={searchQuery || ''}
                onChange={(e) => onSearchChange(e.target.value)}
                className="w-full bg-zinc-900/90 text-white text-xs pl-9 pr-3 py-2 rounded-lg border border-zinc-800 placeholder-zinc-500 focus:outline-none focus:border-amber-400 focus:ring-1 focus:ring-amber-400 transition-all font-medium"
              />
            </div>
          </div>
        )}
      </header>

      {/* TOP MODULES / SECTIONS MENU DRAWER (Opens from Top - clear of bottom system action buttons & iOS notch) */}
      {isMoreOpen && (
        <div
          className="fixed inset-0 bg-slate-950/75 backdrop-blur-xs z-50 flex items-start justify-center px-3 pb-8 animate-in fade-in duration-150"
          style={{
            paddingTop: 'max(4rem, calc(env(safe-area-inset-top, 0px) + 1rem))',
          }}
          onClick={() => setIsMoreOpen(false)}
        >
          <div
            className="bg-zinc-950 border border-zinc-800 text-zinc-100 rounded-2xl w-full max-w-lg p-4 space-y-3.5 shadow-2xl max-h-[80dvh] overflow-y-auto overscroll-contain animate-in slide-in-from-top duration-200"
            onClick={(e) => e.stopPropagation()}
          >
            <div className="flex items-center justify-between border-b border-zinc-800 pb-3">
              <div className="flex items-center space-x-2">
                <div className="p-2 rounded-xl bg-amber-400/20 text-amber-400 border border-amber-500/30">
                  <Layers className="w-5 h-5" />
                </div>
                <div>
                  <h3 className="font-bold text-sm text-zinc-100">All Sections &amp; Direct Links</h3>
                  <p className="text-[11px] text-zinc-400">
                    Sections permitted by Operation Permission Matrix
                  </p>
                </div>
              </div>

              <button
                type="button"
                onClick={() => setIsMoreOpen(false)}
                className="p-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-zinc-400 hover:text-white transition-colors cursor-pointer border border-zinc-800"
                aria-label="Close sections menu"
              >
                <X className="w-4 h-4" />
              </button>
            </div>

            {visibleMoreSections.length === 0 ? (
              <div className="rounded-xl border border-zinc-800 bg-zinc-900/70 p-4 text-center text-xs text-zinc-400">
                No tabs enabled in Operation Permission Matrix for your role.
              </div>
            ) : (
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                {visibleMoreSections.map((sec) => {
                  const Icon = sec.icon;
                  const isSelected =
                    (sec.key === 'escalation' && activeTab === 'escalation') ||
                    (sec.key === 'dispatch' && activeTab === 'dispatch') ||
                    (sec.key === 'jobOrders' && activeTab === 'jobOrders') ||
                    (activeTab === 'checklist' && activeSectionKey === sec.key);

                  return (
                    <button
                      type="button"
                      key={sec.key}
                      onClick={() => handleMoreItemClick(sec.key)}
                      className={`flex items-center justify-between p-2.5 rounded-xl border text-left transition-all cursor-pointer ${
                        isSelected
                          ? 'bg-amber-400/15 border-amber-400 text-amber-400 font-bold shadow-xs'
                          : 'bg-zinc-900/80 border-zinc-800 hover:bg-zinc-900 hover:border-zinc-700 text-zinc-200'
                      }`}
                    >
                      <div className="flex items-center space-x-2.5 min-w-0">
                        <div className={`p-2 rounded-lg border shrink-0 ${sec.color}`}>
                          <Icon className="w-4 h-4" />
                        </div>
                        <div className="min-w-0">
                          <div className="text-xs font-bold truncate text-zinc-100">
                            {sec.title}
                          </div>
                          <div className="text-[10px] text-zinc-400 truncate">
                            {sec.desc}
                          </div>
                        </div>
                      </div>
                      <ChevronRight className="w-4 h-4 text-zinc-500 shrink-0 ml-1" />
                    </button>
                  );
                })}
              </div>
            )}
          </div>
        </div>
      )}
    </>
  );
};
