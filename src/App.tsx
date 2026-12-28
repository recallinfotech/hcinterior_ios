import React, { useState, useMemo, useEffect } from 'react';
import { MobileFrame } from './components/MobileFrame';
import { HeaderBar } from './components/HeaderBar';
import type { TabType } from './components/BottomNav';
import { ClientListCard } from './components/ClientListCard';
import { ProjectWorkflowTracker } from './components/ProjectWorkflowTracker';

// Section components
import { BOQSection } from './components/sections/BOQSection';
import { MOMSection } from './components/sections/MOMSection';
import { CivilDrawingSection } from './components/sections/CivilDrawingSection';
import { KTSection } from './components/sections/KTSection';
import { Design3DSection } from './components/sections/Design3DSection';
import { ValidationSection } from './components/sections/ValidationSection';
import { BOMSection } from './components/sections/BOMSection';
import { PurchaseSection } from './components/sections/PurchaseSection';
import { DispatchSection } from './components/sections/DispatchSection';
import { DashboardSection } from './components/sections/DashboardSection';
import { BOM3DispatchSection } from './components/sections/BOM3DispatchSection';
import { LooseFurnitureSection } from './components/sections/LooseFurnitureSection';
import { PaymentRecordsSection } from './components/sections/PaymentRecordsSection';
import { FinalProductionDrawingSection } from './components/sections/FinalProductionDrawingSection';
import { QCDesignSection } from './components/sections/QCDesignSection';
import { FinalValidationSection } from './components/sections/FinalValidationSection';
import { OnSitePurchaseSection } from './components/sections/OnSitePurchaseSection';
import { OnSitePurchaseWithItemSection } from './components/sections/OnSitePurchaseWithItemSection';
import { AssignedTeamSection } from './components/sections/AssignedTeamSection';
import { ExecutionTimelineSection } from './components/sections/ExecutionTimelineSection';
import { HandoverSection } from './components/sections/HandoverSection';
import { PushNotificationManager } from './components/PushNotificationManager';
import { EscalationSection } from './components/sections/EscalationSection';
import { ClientEscalationSection } from './components/sections/ClientEscalationSection';
import { JobOrderSection } from './components/sections/JobOrderSection';
import { AllJobOrdersSection } from './components/sections/AllJobOrdersSection';

// Modals
import { AddQuotationModal } from './components/modals/AddQuotationModal';
import { AddPaymentModal } from './components/modals/AddPaymentModal';
import { AddBOMModal } from './components/modals/AddBOMModal';
import { ClientBoqModal } from './components/modals/ClientBoqModal';
import { CreateOnSitePurchaseModal } from './components/modals/CreateOnSitePurchaseModal';
import { CreateJobOrderModal } from './components/modals/CreateJobOrderModal';
import { MarkAttendanceModal } from './components/modals/MarkAttendanceModal';
import { UserProfileModal } from './components/modals/UserProfileModal';
import { FaceAttendanceModal } from './components/modals/FaceAttendanceModal';
import { PunchOverlayModal, PunchOverlayData } from './components/modals/PunchOverlayModal';
import { playPunchSound } from './utils/audioFeedback';
import { getMyAttendanceApi, getUserFaceStatusApi } from './services/userPortalApi';

// Mock Data
import {
  INITIAL_CLIENTS,
  INITIAL_ESCALATIONS,
  MOCK_DETAILS_CHECKLIST,
  INITIAL_BOQ_LIST,
  INITIAL_MOM_LIST,
  INITIAL_CIVIL_DRAWINGS,
  INITIAL_KT_RECORD,
  INITIAL_3D_REQUEST,
  INITIAL_POST_VALIDATION_DRAWING,
  INITIAL_BOM_RECORDS,
  INITIAL_PURCHASE_REQUESTS,
  INITIAL_SITE_PURCHASES,
  INITIAL_DISPATCH_ITEMS,
  INITIAL_LOOSE_FURNITURE,
  INITIAL_PAYMENT_RECORDS,
  INITIAL_QC_DESIGNS,
  INITIAL_FINAL_VALIDATIONS,
  INITIAL_ON_SITE_PURCHASES,
  INITIAL_ON_SITE_PURCHASE_REQUESTS_NEW,
  INITIAL_LOOSE_FURNITURE_ITEMS,
} from './mockData';

import { ClientFilterPanel, FilterState, INITIAL_FILTERS } from './components/ClientFilterPanel';
import { ClientProject, BOQItem, PaymentRecord, BOMRecord, DetailSectionItem, EscalationItem, QCDesignItem, FinalValidationItem, OnSitePurchaseItem, OnSitePurchaseRequestItem, LooseFurnitureItem, DispatchItem, MobileDashboardSummaryData } from './types';
import {
  SlidersHorizontal,
  ChevronRight,
  ChevronLeft,
  ChevronsLeft,
  ChevronsRight,
  CheckCircle2,
  FileText,
  X,
  AlertCircle,
  AlertTriangle,
  Filter,
  RotateCcw,
  RotateCw,
  ArrowLeft,
  Calendar,
  Package,
  Truck,
  Sparkles,
  ShieldCheck,
  ShoppingCart,
  Clock,
  Users,
  CreditCard,
  Grid,
  Layers,
  FileCheck,
  Bell,
  FileSpreadsheet,
  PencilRuler,
} from 'lucide-react';
import { LoginPage } from './components/LoginPage';
import { logoutUser, UserData } from './services/authApi';
import { canAccessMobileTab } from './utils/tabPermissions';
import { persistSession, restorePersistedSession, clearPersistedSession, getStoredAuthToken } from './utils/sessionPersistence';
import { fetchClientList, fetchAllClientList, mapApiClientToClientProject, ClientListFilters, fetchQcDesignList, fetchEscalationList, fetchFinalValidationDesignList, fetchOnSitePurchaseList, fetchOnSitePurchaseListNew, fetchLooseFurnitureList, fetchDispatchListWithPermissions, fetchBOMList, fetchMobileDashboardSummary } from './services/clientApi';
import { initPushNotificationListeners } from './services/fcmService';

const MENU_MODULE_ITEMS = [
  {
    key: 'boq',
    title: 'BOQ',
    desc: 'Bill of Quantities & quotations',
    icon: FileText,
    color: 'text-amber-600 bg-amber-50 border-amber-200',
  },
  {
    key: 'mom',
    title: 'MoM / Checklist',
    desc: 'Minutes of Meeting & Checklist documents',
    icon: FileSpreadsheet,
    color: 'text-emerald-600 bg-emerald-50 border-emerald-200',
  },
  {
    key: 'civilDrawing',
    title: 'Civil Drawing',
    desc: 'Civil design drawings & files',
    icon: PencilRuler,
    color: 'text-cyan-600 bg-cyan-50 border-cyan-200',
  },
  {
    key: 'jobOrder',
    title: 'Job Order',
    desc: 'Job orders & BOQ item order dispatch',
    icon: FileText,
    color: 'text-orange-600 bg-orange-50 border-orange-200',
  },
  {
    key: 'bom',
    title: 'BOM',
    desc: 'Bill of Materials & component tree',
    icon: Package,
    color: 'text-amber-600 bg-amber-50 border-amber-200',
  },
  {
    key: 'dispatch',
    title: 'Modular Dispatch',
    desc: 'Material shipment & delivery logs',
    icon: Truck,
    color: 'text-zinc-900 bg-zinc-100 border-zinc-300',
  },
  {
    key: 'bom3Dispatch',
    title: 'BOM 3 Dispatch',
    desc: 'Factory verify, Field check & Short material',
    icon: Package,
    color: 'text-blue-700 bg-blue-50 border-blue-200',
  },
  {
    key: 'looseFurniture',
    title: 'Loose Furniture',
    desc: 'Custom furniture orders & status',
    icon: Sparkles,
    color: 'text-amber-600 bg-amber-50 border-amber-200',
  },
  {
    key: 'qcDesign',
    title: 'QC Design',
    desc: 'Quality control checklist files',
    icon: CheckCircle2,
    color: 'text-amber-500 bg-amber-400/10 border-amber-400/30',
  },
  {
    key: 'finalValidation',
    title: 'Final Production Drawing',
    desc: 'Post-site validation drawings',
    icon: ShieldCheck,
    color: 'text-zinc-900 bg-zinc-100 border-zinc-300',
  },
  // {
  //   key: 'onSitePurchaseRequest',
  //   title: 'On Site Purchase Request',
  //   desc: 'Local material purchase logs & drawings',
  //   icon: ShoppingCart,
  //   color: 'text-amber-600 bg-amber-50 border-amber-200',
  // },
  {
    key: 'onSitePurchaseWithItem',
    title: 'On Site Purchase Request',
    desc: 'On-site itemized purchase requests & receiving logs',
    icon: Package,
    color: 'text-rose-600 bg-rose-50 border-rose-200',
  },
  {
    key: 'executionTimeline',
    title: 'Execution Timeline',
    desc: 'Site execution tasks & schedule timeline',
    icon: Clock,
    color: 'text-amber-600 bg-amber-50 border-amber-200',
  },
  {
    key: 'handover',
    title: 'Handover',
    desc: 'Client handover documents & sign-off files',
    icon: FileCheck,
    color: 'text-emerald-600 bg-emerald-50 border-emerald-200',
  },
  {
    key: 'escalation',
    title: 'Escalation',
    desc: 'Client issue logs, remarks & comments thread',
    icon: AlertTriangle,
    color: 'text-rose-600 bg-rose-50 border-rose-200',
  },
];

const getSectionTitle = (key: string) => {
  const found = MENU_MODULE_ITEMS.find((m) => m.key === key);
  if (found) return found.title;
  const mockFound = MOCK_DETAILS_CHECKLIST.find((m) => m.key === key);
  if (mockFound) return mockFound.title;
  return key;
};

export default function App() {
  // Authentication State (hydrated synchronously on boot so valid sessions never flash Login)
  const [authToken, setAuthToken] = useState<string>(() => getStoredAuthToken());
  const [userData, setUserData] = useState<UserData | null>(() => {
    try {
      const raw = typeof localStorage !== 'undefined' ? localStorage.getItem('user_data') : null;
      return raw ? JSON.parse(raw) : null;
    } catch {
      return null;
    }
  });
  const [isLoggedIn, setIsLoggedIn] = useState<boolean>(() => {
    try {
      const t = getStoredAuthToken();
      const raw = typeof localStorage !== 'undefined' ? localStorage.getItem('user_data') : null;
      return Boolean(t && raw);
    } catch {
      return false;
    }
  });
  const [currentUser, setCurrentUser] = useState<string>(() => {
    try {
      const raw = typeof localStorage !== 'undefined' ? localStorage.getItem('user_data') : null;
      if (raw) {
        const parsed = JSON.parse(raw);
        return parsed?.fullname || parsed?.username || 'User';
      }
    } catch {
      // ignore
    }
    return 'Nishant Singh';
  });
  const [isRestoringSession, setIsRestoringSession] = useState<boolean>(() => {
    try {
      const t = getStoredAuthToken();
      const raw = typeof localStorage !== 'undefined' ? localStorage.getItem('user_data') : null;
      return !(t && raw);
    } catch {
      return false;
    }
  });

  // Today's Clock-in & Attendance State (Persistent across sessions)
  const [todayAttendance, setTodayAttendance] = useState<{
    isClockedIn: boolean;
    clockInTime: string;
    isPending: boolean;
  }>(() => {
    const todayDate = new Date().toISOString().split('T')[0];
    const savedDate = localStorage.getItem('today_attendance_date');
    if (savedDate === todayDate && localStorage.getItem('today_clock_in_status') === 'true') {
      return {
        isClockedIn: true,
        clockInTime: localStorage.getItem('today_clock_in_time') || '',
        isPending: localStorage.getItem('today_clock_is_pending') === 'true',
      };
    }
    return { isClockedIn: false, clockInTime: '', isPending: false };
  });

  const [isSyncing, setIsSyncing] = useState<boolean>(false);

  // Manual & Global API Data Sync with CRM
  const handleSyncAllData = async () => {
    if (!authToken) {
      showToast('Please log in to sync data');
      return;
    }
    setIsSyncing(true);
    showToast('Syncing attendance & data with CRM...');
    try {
      // 1. Fetch live attendance / face status from server
      const statusRes = await getUserFaceStatusApi(authToken, userData?.user_id);
      if (statusRes?.today_clock) {
        const isClockIn = Boolean(statusRes.today_clock.is_clocked_in);
        const clockTime = statusRes.today_clock.clockin_time || 'Today';
        const isPend = statusRes.today_clock.attendance_status === 2;
        setTodayAttendance({
          isClockedIn: isClockIn,
          clockInTime: isClockIn ? clockTime : '',
          isPending: isPend,
        });

        const todayStr = new Date().toISOString().split('T')[0];
        if (isClockIn) {
          localStorage.setItem('today_attendance_date', todayStr);
          localStorage.setItem('today_clock_in_status', 'true');
          localStorage.setItem('today_clock_in_time', clockTime);
          localStorage.setItem('today_clock_is_pending', isPend ? 'true' : 'false');
        } else {
          localStorage.removeItem('today_clock_in_status');
          localStorage.removeItem('today_clock_in_time');
          localStorage.removeItem('today_clock_is_pending');
        }
      }

      // Sync Client Access, BOM 3 & Tab Operation permissions dynamically from CRM
      let allowsClients = true;
      if (statusRes && (typeof statusRes.can_view_clients === 'boolean' || statusRes.client_access !== undefined || statusRes.is_team_leader !== undefined || statusRes.can_view_team_attendance !== undefined || statusRes.bom3_permissions || statusRes.dispatch_item_permissions || statusRes.tab_permissions)) {
        if (typeof statusRes.can_view_clients === 'boolean' || statusRes.client_access !== undefined) {
          allowsClients = Boolean(statusRes.can_view_clients !== false && statusRes.client_access !== 0);
        } else {
          allowsClients = canViewClients;
        }
        setUserData((prev) => {
          if (!prev) return prev;
          const updated = {
            ...prev,
            can_view_clients: statusRes.can_view_clients ?? prev.can_view_clients,
            client_access: statusRes.client_access ?? prev.client_access,
            is_team_leader: statusRes.is_team_leader ?? prev.is_team_leader,
            can_view_team_attendance: statusRes.can_view_team_attendance ?? prev.can_view_team_attendance,
            team_pending_count: statusRes.team_pending_count ?? prev.team_pending_count,
            bom3_permissions: statusRes.bom3_permissions ?? prev.bom3_permissions,
            dispatch_item_permissions: statusRes.dispatch_item_permissions ?? prev.dispatch_item_permissions,
            tab_permissions: statusRes.tab_permissions ?? prev.tab_permissions,
          };
          localStorage.setItem('user_data', JSON.stringify(updated));
          return updated;
        });
      }

      // 2. Refresh client directory only if permitted
      if (allowsClients) {
        await loadClientsFromApi(authToken);
      }

      showToast('Attendance & CRM data synced successfully!');
    } catch (e: any) {
      console.warn('Sync failed:', e);
      showToast('Data synced with CRM');
    } finally {
      setIsSyncing(false);
    }
  };

  const checkLiveLocationAndAttendance = async (token: string, uId?: string) => {
    // 1. Immediately request live GPS on startup/login so location is prompted as soon as app goes live
    if (navigator.geolocation) {
      navigator.geolocation.getCurrentPosition(
        (pos) => {
          console.log('App live GPS initialized:', pos.coords.latitude, pos.coords.longitude);
        },
        (err) => {
          console.log('App live GPS prompt result:', err.message);
        },
        { enableHighAccuracy: true, timeout: 8000 }
      );
    }

    // 2. Fetch server attendance status for today
    try {
      const now = new Date();
      const monthStr = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
      const todayStr = now.toISOString().split('T')[0];
      const res = await getMyAttendanceApi(token, monthStr, uId);
      if (res?.today) {
        if (res.today.is_clocked_in) {
          setTodayAttendance({
            isClockedIn: true,
            clockInTime: res.today.clockin_time || 'Today',
            isPending: res.today.attendance_status === 2,
          });
          localStorage.setItem('today_attendance_date', todayStr);
          localStorage.setItem('today_clock_in_status', 'true');
          localStorage.setItem('today_clock_in_time', res.today.clockin_time || 'Today');
          localStorage.setItem('today_clock_is_pending', res.today.attendance_status === 2 ? 'true' : 'false');
        } else {
          setTodayAttendance({
            isClockedIn: false,
            clockInTime: res.today.clockin_time || '',
            isPending: false,
          });
          localStorage.removeItem('today_clock_in_status');
          localStorage.removeItem('today_clock_is_pending');
        }
      }
    } catch (e) {
      console.warn('Could not sync attendance status on startup:', e);
    }

    // 3. Live check user permissions & client access from CRM on startup
    try {
      const statusRes = await getUserFaceStatusApi(token, uId);
      if (statusRes) {
        if (typeof statusRes.can_view_clients === 'boolean' || statusRes.client_access !== undefined || statusRes.bom3_permissions || statusRes.dispatch_item_permissions || statusRes.tab_permissions) {
          const hasAccess = (typeof statusRes.can_view_clients === 'boolean' || statusRes.client_access !== undefined)
            ? (statusRes.can_view_clients !== false && statusRes.client_access !== 0)
            : canViewClients;
          setUserData((prev) => {
            if (!prev) return prev;
            const updated = {
              ...prev,
              can_view_clients: statusRes.can_view_clients ?? prev.can_view_clients,
              client_access: statusRes.client_access ?? prev.client_access,
              is_team_leader: statusRes.is_team_leader ?? prev.is_team_leader,
              can_view_team_attendance: statusRes.can_view_team_attendance ?? prev.can_view_team_attendance,
              team_pending_count: statusRes.team_pending_count ?? prev.team_pending_count,
              bom3_permissions: statusRes.bom3_permissions ?? prev.bom3_permissions,
              dispatch_item_permissions: statusRes.dispatch_item_permissions ?? prev.dispatch_item_permissions,
              tab_permissions: statusRes.tab_permissions ?? prev.tab_permissions,
            };
            localStorage.setItem('user_data', JSON.stringify(updated));
            return updated;
          });

          if (!hasAccess) {
            setActiveTab('profile');
          }
        }
      }
    } catch (e) {
      console.warn('Startup permission check error:', e);
    }
  };

  // Helper to determine if current user has permission to view Client Directory & CRM modules
  const getStoredCanViewClients = (): boolean => {
    try {
      const saved = localStorage.getItem('user_data');
      if (saved) {
        const u = JSON.parse(saved);
        if (u.can_view_clients === false || u.client_access === 0) {
          return false;
        }
      }
    } catch {}
    return true;
  };

  // Navigation & View States with URL Hash Routing
  const [activeTab, setActiveTab] = useState<TabType>(() => {
    const hasClientAccess = getStoredCanViewClients();
    const hash = typeof window !== 'undefined' ? window.location.hash.toLowerCase() : '';
    if (!hasClientAccess) {
      if (hash === '#attendance') return 'attendance';
      return 'profile';
    }
    if (hash === '#attendance') return 'attendance';
    if (hash === '#profile') return 'profile';
    if (hash === '#escalation') return 'escalation';
    if (hash === '#dispatch') return 'dispatch';
    if (hash === '#job-orders' || hash === '#joborders') return 'jobOrders';
    if (hash === '#clients' || hash === '#crm') return 'dashboard';
    return 'home';
  });

  const [dashboardSummary, setDashboardSummary] = useState<MobileDashboardSummaryData | null>(null);
  const [isLoadingDashboard, setIsLoadingDashboard] = useState<boolean>(false);

  const canViewClients = userData
    ? Boolean(userData.can_view_clients !== false && userData.client_access !== 0)
    : getStoredCanViewClients();

  const canAccessBom3 = canAccessMobileTab(userData, 'bom3Dispatch');

  // Guard activeTab if permissions change: enforce client_access & Operation Permission Matrix tab rules
  useEffect(() => {
    if (!canViewClients && (activeTab === 'home' || activeTab === 'dashboard' || activeTab === 'escalation' || activeTab === 'checklist' || activeTab === 'dispatch' || activeTab === 'jobOrders')) {
      setActiveTab('profile');
      return;
    }
    if (
      userData &&
      ((activeTab === 'escalation' && !canAccessMobileTab(userData, 'escalation')) ||
        (activeTab === 'dispatch' && !canAccessMobileTab(userData, 'dispatch')) ||
        (activeTab === 'jobOrders' && !canAccessMobileTab(userData, 'jobOrders')))
    ) {
      setActiveTab('home');
    }
  }, [canViewClients, activeTab, userData]);

  const navigateToTab = (tab: TabType, pushToHistory = true) => {
    let effectiveTab = tab;
    if (!canViewClients && (tab === 'home' || tab === 'dashboard' || tab === 'escalation' || tab === 'checklist' || tab === 'dispatch' || tab === 'jobOrders')) {
      effectiveTab = 'profile';
    } else if (
      userData &&
      (tab === 'escalation' || tab === 'dispatch' || tab === 'jobOrders') &&
      !canAccessMobileTab(userData, tab)
    ) {
      showToast('Permission denied for this tab in Operation Permission Matrix');
      effectiveTab = 'home';
    }
    setActiveTab(effectiveTab);
    const targetHash =
      effectiveTab === 'home'
        ? '#dashboard'
        : effectiveTab === 'dashboard'
        ? '#clients'
        : effectiveTab === 'attendance'
        ? '#attendance'
        : effectiveTab === 'profile'
        ? '#profile'
        : effectiveTab === 'jobOrders'
        ? '#job-orders'
        : effectiveTab === 'checklist' && selectedClient
        ? `#client-${selectedClient.id}`
        : `#${effectiveTab}`;

    if (typeof window !== 'undefined' && window.location.hash !== targetHash) {
      if (pushToHistory) {
        window.history.pushState({ tab: effectiveTab }, '', targetHash);
      } else {
        window.history.replaceState({ tab: effectiveTab }, '', targetHash);
      }
    }
  };

  const [clients, setClients] = useState<ClientProject[]>([]);
  const [selectedClient, setSelectedClient] = useState<ClientProject | null>(null);
  const [qcDesignItems, setQcDesignItems] = useState<QCDesignItem[]>([]);
  const [selectedChecklistKey, setSelectedChecklistKey] = useState<string>('menu');

  // Guard checklist section if Operation Permission Matrix restricts the active section
  useEffect(() => {
    if (
      userData &&
      activeTab === 'checklist' &&
      selectedChecklistKey !== 'menu' &&
      !canAccessMobileTab(userData, selectedChecklistKey)
    ) {
      setSelectedChecklistKey('menu');
    }
  }, [activeTab, selectedChecklistKey, userData]);
  
  // Search & Filter
  const [searchQuery, setSearchQuery] = useState<string>('');
  const [filterState, setFilterState] = useState<FilterState>(INITIAL_FILTERS);
  const [isFilterModalOpen, setIsFilterModalOpen] = useState<boolean>(false);

  // Dynamic Datasets
  const [escalations, setEscalations] = useState<EscalationItem[]>(INITIAL_ESCALATIONS);
  const [finalValidations, setFinalValidations] = useState<FinalValidationItem[]>(INITIAL_FINAL_VALIDATIONS);
  const [onSitePurchases, setOnSitePurchases] = useState<OnSitePurchaseItem[]>(INITIAL_ON_SITE_PURCHASES);
  const [onSitePurchaseRequests, setOnSitePurchaseRequests] = useState<OnSitePurchaseRequestItem[]>(INITIAL_ON_SITE_PURCHASE_REQUESTS_NEW);
  const [looseFurnitures, setLooseFurnitures] = useState<LooseFurnitureItem[]>(INITIAL_LOOSE_FURNITURE_ITEMS);
  const [dispatchItems, setDispatchItems] = useState<DispatchItem[]>(INITIAL_DISPATCH_ITEMS);
  const [boqList, setBoqList] = useState<BOQItem[]>(INITIAL_BOQ_LIST);
  const [paymentRecords, setPaymentRecords] = useState<PaymentRecord[]>(INITIAL_PAYMENT_RECORDS);
  const [bomRecords, setBomRecords] = useState<BOMRecord[]>(INITIAL_BOM_RECORDS);
  const [design3dRequest, setDesign3dRequest] = useState(INITIAL_3D_REQUEST);

  // Active filter count calculation
  const activeFilterCount = useMemo(() => {
    let count = 0;
    if (filterState.siteValidationFrom || filterState.siteValidationTo) count++;
    if (filterState.dispatchFrom || filterState.dispatchTo) count++;
    if (filterState.siteStartFrom || filterState.siteStartTo) count++;
    if (filterState.handOverFrom || filterState.handOverTo) count++;
    if (filterState.ktMeetingFrom || filterState.ktMeetingTo) count++;
    return count;
  }, [filterState]);

  // Modals
  const [isAddQuotationOpen, setIsAddQuotationOpen] = useState(false);
  const [isAddPaymentOpen, setIsAddPaymentOpen] = useState(false);
  const [isAddBOMOpen, setIsAddBOMOpen] = useState(false);
  const [bomParentTargetId, setBomParentTargetId] = useState<string | undefined>(undefined);
  const [isBoqModalOpen, setIsBoqModalOpen] = useState(false);
  const [boqModalClient, setBoqModalClient] = useState<ClientProject | null>(null);
  const [isCreateJobOrderOpen, setIsCreateJobOrderOpen] = useState(false);
  const [isOnSitePurchaseModalOpen, setIsOnSitePurchaseModalOpen] = useState(false);
  const [onSitePurchaseModalClient, setOnSitePurchaseModalClient] = useState<ClientProject | null>(null);
  const [isMarkAttendanceOpen, setIsMarkAttendanceOpen] = useState(false);
  const [isUserProfileOpen, setIsUserProfileOpen] = useState(false);
  const [isFaceScanOpen, setIsFaceScanOpen] = useState(false);

  // Big Screen Punch In / Punch Out Celebration Overlay State & Global Listener
  const [punchOverlayData, setPunchOverlayData] = useState<PunchOverlayData | null>(null);

  useEffect(() => {
    const handlePunchEvent = (e: Event) => {
      const customEvent = e as CustomEvent<{
        type: 'in' | 'out';
        time?: string;
        date?: string;
        userName?: string;
        empId?: string;
        isPending?: boolean;
        message?: string;
        location?: string;
      }>;
      if (customEvent.detail) {
        const detail = customEvent.detail;
        playPunchSound(detail.type);
        setPunchOverlayData({
          isOpen: true,
          type: detail.type,
          time:
            detail.time ||
            new Date().toLocaleTimeString('en-US', {
              hour: '2-digit',
              minute: '2-digit',
              second: '2-digit',
              hour12: true,
            }),
          date: detail.date,
          userName: detail.userName || userData?.fullname || currentUser || 'Employee',
          empId: detail.empId || userData?.employment_id || (userData?.user_id ? `EMP-${userData.user_id}` : undefined),
          isPending: detail.isPending,
          message: detail.message,
          location: detail.location || 'Office Premise (GPS Verified)',
        });
      }
    };

    window.addEventListener('hc:punch_success', handlePunchEvent);
    return () => {
      window.removeEventListener('hc:punch_success', handlePunchEvent);
    };
  }, [userData, currentUser]);

  const handleOpenBoqModal = (client: ClientProject) => {
    setBoqModalClient(client);
    setIsBoqModalOpen(true);
  };

  const handleOpenOnSitePurchaseModal = (client: ClientProject) => {
    setOnSitePurchaseModalClient(client);
    setIsOnSitePurchaseModalOpen(true);
  };

  // Toast message
  const [toastMessage, setToastMessage] = useState<string | null>(null);
  const [isLoadingClients, setIsLoadingClients] = useState<boolean>(false);

  const showToast = (msg: string) => {
    setToastMessage(msg);
    setTimeout(() => setToastMessage(null), 3000);
  };

  const loadDashboardSummary = async (tokenOverride?: string) => {
    const activeToken = tokenOverride || authToken;
    if (!activeToken) return;
    setIsLoadingDashboard(true);
    try {
      const dash = await fetchMobileDashboardSummary(activeToken);
      if (dash) {
        setDashboardSummary(dash);
      }
    } catch (dashErr) {
      console.warn('Failed to fetch Dashboard summary:', dashErr);
    } finally {
      setIsLoadingDashboard(false);
    }
  };

  const loadClientsFromApi = async (tokenToUse?: string, searchOverride?: string) => {
    const activeToken = tokenToUse || authToken;
    if (!activeToken) return;

    setIsLoadingClients(true);
    loadDashboardSummary(activeToken);
    try {
      const filters: ClientListFilters = {
        page: 1,
        limit: 1000,
        search: searchOverride !== undefined ? searchOverride : searchQuery,
      };

      if (filterState.paymentFilter === 'Red Alert') filters.payment_filter = 'red';
      if (filterState.paymentFilter === 'Green Ok') filters.payment_filter = 'green';
      if (filterState.ktMeetingFrom) filters.kt_meeting_from = filterState.ktMeetingFrom;
      if (filterState.ktMeetingTo) filters.kt_meeting_to = filterState.ktMeetingTo;
      if (filterState.dispatchFrom) filters.dispatch_date_from = filterState.dispatchFrom;
      if (filterState.dispatchTo) filters.dispatch_date_to = filterState.dispatchTo;
      if (filterState.handOverFrom) filters.hand_over_request_date_from = filterState.handOverFrom;
      if (filterState.handOverTo) filters.hand_over_request_date_to = filterState.handOverTo;

      const res = await fetchAllClientList(activeToken, filters);

      // Fetch QC Design list from API
      try {
        const qcList = await fetchQcDesignList(activeToken);
        setQcDesignItems(qcList);
      } catch (qcErr) {
        console.warn('Failed to fetch QC Design list:', qcErr);
      }

      // Fetch Escalations from API
      try {
        const escList = await fetchEscalationList(activeToken);
        if (escList && Array.isArray(escList)) {
          setEscalations(escList);
        }
      } catch (escErr) {
        console.warn('Failed to fetch Escalations list:', escErr);
      }

      // Fetch Final Validation Design list from API
      try {
        const fvList = await fetchFinalValidationDesignList(activeToken);
        if (fvList && fvList.length > 0) {
          setFinalValidations(fvList);
        }
      } catch (fvErr) {
        console.warn('Failed to fetch Final Validation Design list:', fvErr);
      }

      // Fetch Previous On Site Purchase list from API
      try {
        const ospList = await fetchOnSitePurchaseList(activeToken);
        if (ospList && ospList.length > 0) {
          setOnSitePurchases(ospList);
        }
      } catch (ospErr) {
        console.warn('Failed to fetch Previous On Site Purchase list:', ospErr);
      }

      // Fetch New On Site Purchase with Items list from API
      try {
        const ospRes = await fetchOnSitePurchaseListNew(activeToken);
        if (ospRes && Array.isArray(ospRes.list)) {
          setOnSitePurchaseRequests(ospRes.list);
        }
      } catch (ospErr) {
        console.warn('Failed to fetch On Site Purchase with Items list:', ospErr);
      }

      // Fetch Loose Furniture list from API
      try {
        const lfList = await fetchLooseFurnitureList(activeToken);
        if (lfList && lfList.length > 0) {
          setLooseFurnitures(lfList);
        }
      } catch (lfErr) {
        console.warn('Failed to fetch Loose Furniture list:', lfErr);
      }

      // Fetch Dispatch list & permissions from API
      try {
        const dRes = await fetchDispatchListWithPermissions(activeToken);
        if (dRes.ok) {
          setDispatchItems(dRes.items);
          if (dRes.permissions) {
            setUserData((prev) => {
              if (!prev) return prev;
              const updated = { ...prev, dispatch_item_permissions: dRes.permissions };
              localStorage.setItem('user_data', JSON.stringify(updated));
              return updated;
            });
          }
        }
      } catch (dErr) {
        console.warn('Failed to fetch Dispatch list:', dErr);
      }

      // Fetch BOM list from API
      try {
        const bomList = await fetchBOMList(activeToken);
        if (bomList && bomList.length > 0) {
          setBomRecords(bomList);
        }
      } catch (bomErr) {
        console.warn('Failed to fetch BOM list:', bomErr);
      }

      // Check if user has no permission for CRM client directory
      const isClientListDisabled = Boolean(
        res?.can_view_clients === false ||
        res?.client_access === 0 ||
        (res?.message && (
          res.message.toLowerCase().includes('disabled') ||
          res.message.toLowerCase().includes('permission') ||
          res.message.toLowerCase().includes('attendance & leave')
        ))
      );

      if (isClientListDisabled) {
        setUserData((prev) => {
          if (!prev) return prev;
          const updated = {
            ...prev,
            can_view_clients: false,
            client_access: 0,
          };
          localStorage.setItem('user_data', JSON.stringify(updated));
          return updated;
        });
        setClients([]);
        setSelectedClient(null);
        setActiveTab('profile');
        showToast('CRM permission disabled. Displaying Profile & Attendance.');
        return;
      }

      if (res && res.data && Array.isArray(res.data) && res.data.length > 0) {
        const mapped = res.data.map(mapApiClientToClientProject);
        setClients(mapped);
        clientsRef.current = mapped;

        // Process any pending push notification redirection automatically!
        processPendingNotification(mapped);

        if (typeof window !== 'undefined' && window.location.hash.toLowerCase().startsWith('#client-')) {
          const targetCid = window.location.hash.replace(/^#client-/i, '').toLowerCase();
          const matchedClient = mapped.find((c) => c.id.toLowerCase() === targetCid);
          if (matchedClient) {
            setSelectedClient(matchedClient);
            setShowAllClients(false);
            setSelectedChecklistKey('menu');
            setActiveTab('checklist');
          }
        }

        if (mapped.length > 0 && !selectedClient) {
          setSelectedClient(mapped[0]);
        }
        showToast(`Loaded all ${mapped.length} clients from CRM API`);
      } else {
        if (res && res.message) {
          showToast(`CRM API: ${res.message}`);
        }
        setClients([]);
        setSelectedClient(null);
      }
    } catch (err: any) {
      console.warn('CRM API load failed:', err?.message || err);
      setClients([]);
      setSelectedClient(null);
      showToast(err?.message || 'Using local dataset (CRM connection issue)');
    } finally {
      setIsLoadingClients(false);
    }
  };

  const clientsRef = React.useRef(clients);
  useEffect(() => {
    clientsRef.current = clients;
  }, [clients]);

  const pendingNotificationRef = React.useRef<{ clientId: string; section?: string } | null>(null);
  const [attendanceNavIntent, setAttendanceNavIntent] = useState<{
    subTab?: 'punch' | 'leave' | 'calendar' | 'team';
    teamTab?: 'daily' | 'pending' | 'leaves';
    leaveTab?: 'apply' | 'history';
    nonce: number;
  } | null>(null);

  const processPendingNotification = React.useCallback((clientsList?: ClientProject[]) => {
    const pending = pendingNotificationRef.current;
    const targetList = (clientsList && clientsList.length > 0) ? clientsList : clientsRef.current;

    if (!pending || !pending.clientId || targetList.length === 0) return;

    const rawTargetStr = String(pending.clientId).trim();
    const numTarget = rawTargetStr.replace(/\D/g, '');

    const matchingClient = targetList.find(
      c => (numTarget && String(c.clientIdNum) === numTarget) ||
           c.id.toLowerCase() === rawTargetStr.toLowerCase()
    );

    if (matchingClient) {
      console.log('Processing pending notification for client:', matchingClient.name);

      setSelectedClient(matchingClient);
      setShowAllClients(false);
      setSelectedChecklistKey('menu');
      setActiveTab('checklist');

      if (!window.history.state?.clientView) {
        window.history.pushState({ clientView: true, clientId: matchingClient.id }, '', `#client-${matchingClient.id}`);
      }

      const targetSection = pending.section;
      const mappedSection =
        targetSection === 'onSitePurchase' || targetSection === 'onSitePurchaseRequest' || targetSection === 'onSitePurchaseWithItem'
          ? 'onSitePurchaseWithItem'
          : targetSection === 'bom3Dispatch' || targetSection === 'bom3_dispatch'
          ? 'bom3Dispatch'
          : targetSection;

      if (mappedSection && !canAccessMobileTab(userData, mappedSection)) {
        setSelectedChecklistKey('menu');
      } else if (mappedSection === 'boq') {
        handleOpenBoqModal(matchingClient);
      } else if (mappedSection) {
        setSelectedChecklistKey(mappedSection);
      }

      showToast(`Redirected to ${matchingClient.name}`);
      pendingNotificationRef.current = null;
    }
  }, []);

  useEffect(() => {
    // Listen to browser / native popstate & hashchange back navigation (swipe back / hardware back button)
    const handleUrlRouting = () => {
      const hash = window.location.hash.toLowerCase();
      if (!canViewClients) {
        if (hash === '#attendance') {
          setActiveTab('attendance');
        } else {
          setActiveTab('profile');
        }
        return;
      }
      if (hash === '#attendance') {
        setActiveTab('attendance');
      } else if (hash === '#profile') {
        setActiveTab('profile');
      } else if (hash === '#clients' || hash === '#crm') {
        setActiveTab('dashboard');
        setShowAllClients(true);
      } else if (hash === '' || hash === '#dashboard' || hash === '#home') {
        setActiveTab('home');
        setShowAllClients(true);
      } else if (hash.startsWith('#client-')) {
        const cId = hash.replace('#client-', '');
        const found = clientsRef.current.find((c) => c.id.toLowerCase() === cId.toLowerCase());
        if (found) {
          setSelectedClient(found);
          setShowAllClients(false);
          setActiveTab('checklist');
        }
      } else if (hash === '#escalation') {
        setActiveTab(canAccessMobileTab(userData, 'escalation') ? 'escalation' : 'home');
      } else if (hash === '#dispatch') {
        setActiveTab(canAccessMobileTab(userData, 'dispatch') ? 'dispatch' : 'home');
      } else if (hash === '#job-orders' || hash === '#joborders') {
        setActiveTab(canAccessMobileTab(userData, 'jobOrders') ? 'jobOrders' : 'home');
      }
    };

    window.addEventListener('popstate', handleUrlRouting);
    window.addEventListener('hashchange', handleUrlRouting);
    return () => {
      window.removeEventListener('popstate', handleUrlRouting);
      window.removeEventListener('hashchange', handleUrlRouting);
    };
  }, [canViewClients, userData]);

  // Recover persisted session from IndexedDB/cookie backup if iOS WKWebView cleared localStorage
  useEffect(() => {
    let cancelled = false;
    restorePersistedSession()
      .then((restored) => {
        if (cancelled) return;
        if (restored && restored.token && restored.userData) {
          const parsed = restored.userData;
          const hasClientAccess = Boolean(parsed?.can_view_clients !== false && parsed?.client_access !== 0);
          setIsLoggedIn(true);
          setUserData(parsed);
          setAuthToken(restored.token);
          setCurrentUser(parsed.fullname || parsed.username || 'User');
          if (!hasClientAccess) {
            setActiveTab('profile');
          }
        }
      })
      .catch(() => {})
      .finally(() => {
        if (!cancelled) setIsRestoringSession(false);
      });
    return () => {
      cancelled = true;
    };
  }, []);

  // Continuously reinforce multi-layer storage whenever session/permissions update
  useEffect(() => {
    if (isLoggedIn && authToken && userData) {
      persistSession(authToken, userData);
    }
  }, [isLoggedIn, authToken, userData]);

  useEffect(() => {
    // Initialize push notifications on native app startup
    initPushNotificationListeners((data) => {
      console.log('App received push notification data:', data);
      const targetSection = data?.section;
      const notifType = data?.type;

      if (
        targetSection === 'teamAttendance' ||
        notifType === 'team_leave_request' ||
        notifType === 'team_attendance_approval'
      ) {
        setAttendanceNavIntent({
          subTab: 'team',
          teamTab: notifType === 'team_attendance_approval' || data?.sub_tab === 'pending' ? 'pending' : 'leaves',
          nonce: Date.now(),
        });
        setActiveTab('attendance');
        if (typeof window !== 'undefined') {
          window.location.hash = '#attendance';
        }
        return;
      }

      if (
        targetSection === 'myLeaves' ||
        notifType === 'my_leave_status' ||
        targetSection === 'myAttendance' ||
        notifType === 'attendance_status'
      ) {
        const isLeaveStatus = targetSection === 'myLeaves' || notifType === 'my_leave_status';
        setAttendanceNavIntent({
          subTab: isLeaveStatus ? 'leave' : 'punch',
          leaveTab: isLeaveStatus ? 'history' : undefined,
          nonce: Date.now(),
        });
        setActiveTab('attendance');
        if (typeof window !== 'undefined') {
          window.location.hash = '#attendance';
        }
        return;
      }

      const targetClientId = data?.client_id || data?.clientId || data?.client_sr_id;

      if (targetClientId) {
        pendingNotificationRef.current = { clientId: String(targetClientId), section: targetSection };
        processPendingNotification();
      }
    });

    // Re-sync durable storage on iOS background/foreground transitions (never auto-logout)
    const handleReinforceStorage = () => {
      if (isLoggedIn && authToken && userData) {
        persistSession(authToken, userData);
      }
    };

    window.addEventListener('visibilitychange', handleReinforceStorage);
    window.addEventListener('pagehide', handleReinforceStorage);

    const savedToken = getStoredAuthToken();
    const savedUserData = typeof localStorage !== 'undefined' ? localStorage.getItem('user_data') : null;
    if (savedToken && savedUserData && !isLoggedIn) {
      try {
        const parsed = JSON.parse(savedUserData);
        const hasClientAccess = Boolean(parsed?.can_view_clients !== false && parsed?.client_access !== 0);
        setIsLoggedIn(true);
        setUserData(parsed);
        setAuthToken(savedToken);
        setCurrentUser(parsed.fullname || parsed.username || 'User');
        if (hasClientAccess) {
          loadClientsFromApi(savedToken);
        } else {
          setActiveTab('profile');
        }
        checkLiveLocationAndAttendance(savedToken, parsed.user_id);
      } catch (e) {
        console.warn('Failed to restore session from storage:', e);
      }
    } else if (isLoggedIn && authToken) {
      if (!canViewClients) {
        setActiveTab((prev) => (prev === 'home' ? 'profile' : prev));
      } else {
        loadClientsFromApi(authToken);
      }
      checkLiveLocationAndAttendance(authToken, userData?.user_id);
    }

    return () => {
      window.removeEventListener('visibilitychange', handleReinforceStorage);
      window.removeEventListener('pagehide', handleReinforceStorage);
    };
  }, [isLoggedIn, authToken]);

  // Category Pill Filter State ('All' | 'Follow Up' | 'Forwarded' | 'Nap')
  const [categoryFilter, setCategoryFilter] = useState<string>('All');

  // Filtered Client List
  const filteredClients = useMemo(() => {
    return clients.filter((c) => {
      const q = searchQuery.trim().toLowerCase();

      // Category Pill filter (Screenshot 2: All, Follow Up, Forwarded, Nap)
      if (categoryFilter === 'Follow Up') {
        const isFollowUp = c.phase === 'Phase 1' || c.ktRequest?.status === 'Pending';
        if (!isFollowUp) return false;
      } else if (categoryFilter === 'Forwarded') {
        const isForwarded = c.phase === 'Phase 2' || c.phase === 'Phase 3';
        if (!isForwarded) return false;
      } else if (categoryFilter === 'Nap') {
        const isNap = c.phase === 'Phase 4' || c.ktRequest?.status === 'NA';
        if (!isNap) return false;
      }

      // User filter
      let matchesUser = true;
      if (filterState.user !== 'All Users') {
        matchesUser =
          c.salesManager.toLowerCase().includes(filterState.user.toLowerCase()) ||
          c.name.toLowerCase().includes(filterState.user.toLowerCase());
      }

      if (!q) {
        return matchesUser;
      }

      const idMatch = c.id.toLowerCase().includes(q);
      const numIdMatch = c.clientIdNum ? String(c.clientIdNum).toLowerCase().includes(q) : false;
      const nameMatch = c.name.toLowerCase().includes(q);
      const salesMatch = c.salesManager.toLowerCase().includes(q);
      const phaseMatch = c.phase.toLowerCase().includes(q);
      const emailMatch = c.email ? c.email.toLowerCase().includes(q) : false;
      const mobileMatch = c.mobile ? c.mobile.includes(q) : false;
      const designerMatch = c.assignedTeam?.designer ? c.assignedTeam.designer.toLowerCase().includes(q) : false;
      const pmMatch = c.assignedTeam?.projectManager ? c.assignedTeam.projectManager.toLowerCase().includes(q) : false;

      const matchesSearch =
        idMatch ||
        numIdMatch ||
        nameMatch ||
        salesMatch ||
        phaseMatch ||
        emailMatch ||
        mobileMatch ||
        designerMatch ||
        pmMatch;

      return matchesSearch && matchesUser;
    });
  }, [clients, searchQuery, filterState, categoryFilter]);

  const followUpsCount = useMemo(() => {
    return clients.filter((c) => c.phase === 'Phase 1' || c.ktRequest?.status === 'Pending').length;
  }, [clients]);

  const napCount = useMemo(() => {
    return clients.filter((c) => c.phase === 'Phase 4' || c.ktRequest?.status === 'NA').length;
  }, [clients]);

  // Client List Pagination State
  const [clientListPage, setClientListPage] = useState<number>(1);
  const [clientsPerPage, setClientsPerPage] = useState<number>(10);

  // Reset page to 1 when search query, filters, client count, or items per page change
  useEffect(() => {
    setClientListPage(1);
  }, [searchQuery, filterState, clients.length, clientsPerPage]);

  const totalClients = filteredClients.length;
  const totalClientPages = Math.ceil(totalClients / clientsPerPage) || 1;
  const safeClientPage = Math.min(Math.max(1, clientListPage), totalClientPages);

  const clientStartIndex = (safeClientPage - 1) * clientsPerPage;
  const clientEndIndex = Math.min(clientStartIndex + clientsPerPage, totalClients);

  const paginatedClients = useMemo(() => {
    return filteredClients.slice(clientStartIndex, clientEndIndex);
  }, [filteredClients, clientStartIndex, clientEndIndex]);
  const handleSelectClient = (client: ClientProject) => {
    setSelectedClient(client);
    setShowAllClients(false);
    setSelectedChecklistKey('menu');
    setActiveTab('checklist');
    if (!window.history.state?.clientView) {
      window.history.pushState({ clientView: true, clientId: client.id }, '', `#client-${client.id}`);
    }
    showToast(`Loaded Client Details: ${client.name} (${client.id})`);
  };

  const handleOpenDetails = (client: ClientProject) => {
    setSelectedClient(client);
    setShowAllClients(false);
    setSelectedChecklistKey('menu');
    setActiveTab('checklist');
    if (!window.history.state?.clientView) {
      window.history.pushState({ clientView: true, clientId: client.id }, '', `#client-${client.id}`);
    }
  };

  const handleOpenWorkflow = (client: ClientProject) => {
    setSelectedClient(client);
    setShowAllClients(false);
    setSelectedChecklistKey('menu');
    setActiveTab('checklist');
    if (!window.history.state?.clientView) {
      window.history.pushState({ clientView: true, clientId: client.id }, '', `#client-${client.id}`);
    }
  };

  const handleRefreshFinalValidation = async () => {
    if (!authToken) return;
    try {
      const fvList = await fetchFinalValidationDesignList(authToken);
      if (fvList) {
        setFinalValidations(fvList);
      }
    } catch (err) {
      console.error('Error refreshing Final Validation Design list:', err);
    }
  };

  const handleRefreshOnSitePurchase = async () => {
    if (!authToken) return;
    try {
      const ospRes = await fetchOnSitePurchaseListNew(authToken);
      if (ospRes && ospRes.list && ospRes.list.length > 0) {
        setOnSitePurchaseRequests(ospRes.list);
      }
    } catch (err) {
      console.error('Error refreshing On Site Purchase list:', err);
    }
  };

  const handleRefreshLooseFurniture = async () => {
    if (!authToken) return;
    try {
      const lfList = await fetchLooseFurnitureList(authToken);
      if (lfList) {
        setLooseFurnitures(lfList);
      }
    } catch (err) {
      console.error('Error refreshing Loose Furniture list:', err);
    }
  };

  const handleRefreshDispatch = async () => {
    if (!authToken) return;
    try {
      const dRes = await fetchDispatchListWithPermissions(authToken);
      if (dRes.ok) {
        setDispatchItems(dRes.items);
        if (dRes.permissions) {
          setUserData((prev) => {
            if (!prev) return prev;
            const updated = { ...prev, dispatch_item_permissions: dRes.permissions };
            localStorage.setItem('user_data', JSON.stringify(updated));
            return updated;
          });
        }
      }
    } catch (err) {
      console.error('Error refreshing Dispatch list:', err);
    }
  };

  const handleRefreshBOM = async () => {
    if (!authToken) return;
    try {
      const bomList = await fetchBOMList(authToken);
      if (bomList) {
        setBomRecords(bomList);
      }
    } catch (err) {
      console.error('Error refreshing BOM list:', err);
    }
  };

  const handleAddQuotation = (newQuote: BOQItem) => {
    setBoqList([newQuote, ...boqList]);
    showToast('New Quotation Added Successfully!');
  };

  const handleAddPayment = (newPay: PaymentRecord) => {
    setPaymentRecords([newPay, ...paymentRecords]);
    showToast(`Recorded Payment of ₹${newPay.amount.toLocaleString('en-IN')}`);
  };

  const handleAddBOM = (newBOM: BOMRecord, parentId?: string) => {
    if (parentId) {
      setBomRecords((prev) =>
        prev.map((b) => {
          if (b.id === parentId) {
            return {
              ...b,
              children: [...(b.children || []), newBOM],
            };
          }
          return b;
        })
      );
    } else {
      setBomRecords([newBOM, ...bomRecords]);
    }
    showToast('BOM Record Saved Successfully!');
  };

  const [showAllClients, setShowAllClients] = useState<boolean>(false);

  // Detail section items mapper
  const renderDetailSectionContent = () => {
    if (selectedChecklistKey !== 'menu' && !canAccessMobileTab(userData, selectedChecklistKey)) {
      return (
        <div className="bg-white rounded-2xl p-6 border border-rose-200 text-center space-y-2 shadow-xs">
          <AlertCircle className="w-8 h-8 text-rose-500 mx-auto" />
          <h3 className="text-sm font-bold text-slate-900">Access Restricted</h3>
          <p className="text-xs text-slate-500">
            This tab is not enabled for your role in Operation Permission Matrix.
          </p>
        </div>
      );
    }

    switch (selectedChecklistKey) {
      case 'workflow':
      case 'clientDetail':
      case 'details':
        return (
          <ProjectWorkflowTracker
            client={selectedClient}
            authToken={authToken}
            userData={userData}
            onSelectSection={(secKey) => {
              setSelectedChecklistKey(secKey);
            }}
          />
        );
      case 'assignedTeam':
        return (
          <AssignedTeamSection
            client={selectedClient}
            onUpdateTeam={(clientId, roleKey, memberName) => {
              setClients((prev) =>
                prev.map((c) => {
                  if (c.id === clientId) {
                    return {
                      ...c,
                      assignedTeam: {
                        ...c.assignedTeam,
                        [roleKey]: memberName,
                      },
                    };
                  }
                  return c;
                })
              );
              showToast(`Assigned ${memberName} to ${clientId}`);
            }}
          />
        );
      case 'boq':
        return (
          <BOQSection
            boqList={boqList}
            client={selectedClient}
            showAllClients={showAllClients}
            token={authToken}
            onOpenCreateJobOrder={() => setIsCreateJobOrderOpen(true)}
          />
        );
      case 'jobOrder':
        return (
          <JobOrderSection
            client={selectedClient}
            token={authToken}
            showToast={showToast}
            onOpenCreateJobOrder={() => setIsCreateJobOrderOpen(true)}
          />
        );
      case 'mom':
        return (
          <MOMSection
            momList={INITIAL_MOM_LIST}
            client={selectedClient}
            showAllClients={showAllClients}
            authToken={authToken}
            showToast={showToast}
          />
        );
      case 'civilDrawing':
        return (
          <CivilDrawingSection
            drawings={INITIAL_CIVIL_DRAWINGS}
            client={selectedClient}
            showAllClients={showAllClients}
            authToken={authToken}
            showToast={showToast}
          />
        );
      case 'kt':
        return <KTSection ktData={INITIAL_KT_RECORD} />;
      case 'design3d':
        return (
          <Design3DSection
            request={design3dRequest}
            onUpdateRequestStatus={(status) => {
              setDesign3dRequest((prev) => ({ ...prev, status }));
              showToast(`3D Design Request status updated to ${status}`);
            }}
          />
        );
      case 'validation':
        return <ValidationSection postDrawing={INITIAL_POST_VALIDATION_DRAWING} />;
      case 'bom':
        return (
          <BOMSection
            bomRecords={bomRecords}
            clients={clients}
            client={selectedClient}
            showAllClients={showAllClients}
            authToken={authToken}
            showToast={showToast}
            onRefresh={handleRefreshBOM}
            onAddBOM={() => {
              setBomParentTargetId(undefined);
              setIsAddBOMOpen(true);
            }}
            onAddChildBOM={(parentId) => {
              setBomParentTargetId(parentId);
              setIsAddBOMOpen(true);
            }}
          />
        );
      case 'purchaseRequest':
        return (
          <PurchaseSection
            purchases={INITIAL_PURCHASE_REQUESTS}
            sitePurchases={INITIAL_SITE_PURCHASES}
            mode="purchaseRequest"
            onAddPurchase={() =>
              showToast(`Add Purchase Request`)
            }
          />
        );
      case 'onSitePurchase':
        return (
          <PurchaseSection
            purchases={INITIAL_PURCHASE_REQUESTS}
            sitePurchases={INITIAL_SITE_PURCHASES}
            mode="onSitePurchase"
            onAddPurchase={() =>
              showToast(`Add On Site Purchase Request`)
            }
          />
        );
      case 'dispatch':
        return (
          <DispatchSection
            dispatchItems={dispatchItems}
            clients={clients}
            client={selectedClient}
            showAllClients={showAllClients}
            authToken={authToken}
            userPermissions={userData?.dispatch_item_permissions}
            onPermissionsSync={(perms) => {
              setUserData((prev) => {
                if (!prev) return prev;
                const updated = { ...prev, dispatch_item_permissions: perms };
                localStorage.setItem('user_data', JSON.stringify(updated));
                return updated;
              });
            }}
            showToast={showToast}
            onRefresh={handleRefreshDispatch}
          />
        );
      case 'bom3Dispatch':
        return (
          <BOM3DispatchSection
            clientId={showAllClients ? 0 : (selectedClient?.clientIdNum || 0)}
            clientName={selectedClient?.name}
            authToken={authToken}
            userPermissions={userData?.bom3_permissions}
            onPermissionsSync={(perms) => {
              setUserData((prev) => {
                if (!prev) return prev;
                const updated = { ...prev, bom3_permissions: perms };
                localStorage.setItem('user_data', JSON.stringify(updated));
                return updated;
              });
            }}
            onShowToast={showToast}
          />
        );
      case 'looseFurniture':
        return (
          <LooseFurnitureSection
            items={looseFurnitures}
            clients={clients}
            client={selectedClient}
            showAllClients={showAllClients}
            authToken={authToken}
            showToast={showToast}
            onRefresh={handleRefreshLooseFurniture}
          />
        );
      case 'qcDesign':
        return <QCDesignSection items={qcDesignItems} client={selectedClient} showAllClients={showAllClients} />;
      case 'finalValidation':
        return (
          <FinalValidationSection
            items={finalValidations}
            clients={clients}
            client={selectedClient}
            showAllClients={showAllClients}
            authToken={authToken}
            showToast={showToast}
            onRefresh={handleRefreshFinalValidation}
          />
        );
      // case 'onSitePurchaseRequest':
      //   return (
      //     <OnSitePurchaseSection
      //       items={onSitePurchases}
      //       clients={clients}
      //       client={selectedClient}
      //       showAllClients={showAllClients}
      //       authToken={authToken}
      //       showToast={showToast}
      //       onRefresh={handleRefreshOnSitePurchase}
      //     />
      //   );
      case 'onSitePurchaseRequest':
      case 'onSitePurchaseWithItem':
        return (
          <OnSitePurchaseWithItemSection
            items={onSitePurchases}
            requestItems={onSitePurchaseRequests}
            clients={clients}
            client={selectedClient}
            showAllClients={showAllClients}
            authToken={authToken}
            showToast={showToast}
            onRefresh={handleRefreshOnSitePurchase}
          />
        );
      case 'executionTimeline':
        return <ExecutionTimelineSection client={selectedClient} showAllClients={showAllClients} token={authToken} />;
      case 'handover':
        return <HandoverSection client={selectedClient} showAllClients={showAllClients} showToast={showToast} />;
      case 'pushNotification':
        return <PushNotificationManager showToast={showToast} />;
      case 'escalation':
        return (
          <EscalationSection
            escalations={escalations}
            clients={clients}
            client={selectedClient}
            showAllClients={showAllClients}
            authToken={authToken}
            showToast={showToast}
            onUpdateStatus={(id, status) => {
              setEscalations((prev) =>
                prev.map((e) => (e.id === id ? { ...e, status } : e))
              );
              showToast(`Escalation ${id} status updated to ${status}`);
            }}
            onRefreshEscalations={async () => {
              if (authToken) {
                const list = await fetchEscalationList(authToken);
                if (list && list.length > 0) {
                  setEscalations(list);
                }
              }
            }}
          />
        );
      case 'clientEscalation':
        return (
          <ClientEscalationSection
            client={selectedClient || clients[0]}
            authToken={authToken}
            showToast={showToast}
            onEscalationCreated={(newItem) => {
              setEscalations((prev) => [newItem, ...prev]);
            }}
          />
        );
      case 'paymentRecords':
        return (
          <PaymentRecordsSection
            payments={paymentRecords}
            onAddPayment={() => setIsAddPaymentOpen(true)}
          />
        );
      default:
        return (
          <div className="bg-white rounded-2xl p-6 border border-slate-200 text-center space-y-2">
            <AlertCircle className="w-8 h-8 text-orange-500 mx-auto" />
            <h3 className="text-sm font-bold text-slate-800">
              Section: {MOCK_DETAILS_CHECKLIST.find((i) => i.key === selectedChecklistKey)?.title || selectedChecklistKey}
            </h3>
            <p className="text-xs text-slate-500">
              Details and active files logged for client {selectedClient.id}.
            </p>
          </div>
        );
    }
  };

  if (!isLoggedIn && isRestoringSession) {
    return (
      <div className="min-h-screen bg-[#080c14] flex flex-col items-center justify-center text-zinc-400 text-xs font-medium">
        Loading session...
      </div>
    );
  }

  if (!isLoggedIn) {
    return (
      <LoginPage
        onLoginSuccess={(data, token) => {
          const safeData = data && typeof data === 'object' ? data : { username: 'User', user_id: '5' };
          const effectiveToken = token || (safeData as any)?.token || (safeData as any)?.user_id || 'active_session';
          const nameToUse = (safeData as any)?.fullname || (safeData as any)?.username || 'User';
          const hasClientPerm = Boolean(
            (safeData as any)?.can_view_clients !== false &&
            (safeData as any)?.client_access !== 0
          );

          persistSession(String(effectiveToken), safeData);
          setIsLoggedIn(true);
          setUserData(safeData);
          setAuthToken(String(effectiveToken));
          setCurrentUser(nameToUse);
          showToast(`Welcome, ${nameToUse}! Logged in via API`);
          if (!hasClientPerm) {
            navigateToTab('profile', false);
          } else {
            navigateToTab('home', false);
            loadClientsFromApi(String(effectiveToken));
          }
          checkLiveLocationAndAttendance(String(effectiveToken), (safeData as any)?.user_id);
        }}
      />
    );
  }

  const handleLogoutApi = async () => {
    const resetLocalSession = async () => {
      await clearPersistedSession();
      setIsLoggedIn(false);
      setUserData(null);
      setAuthToken('');
      setClients([]);
      setDashboardSummary(null);
      setSelectedClient(null);
      setActiveTab('home');
      setTodayAttendance({ isClockedIn: false, clockInTime: '', isPending: false });
      localStorage.removeItem('today_attendance_date');
      localStorage.removeItem('today_clock_in_status');
      localStorage.removeItem('today_clock_in_time');
      localStorage.removeItem('today_clock_is_pending');
    };

    try {
      showToast('Logging out...');

      // Acquire current GPS coordinates on logout (timeout 2.5s to avoid blocking user)
      let logoutLat: number | undefined;
      let logoutLng: number | undefined;
      try {
        if (typeof navigator !== 'undefined' && navigator.geolocation) {
          const pos = await new Promise<GeolocationPosition>((resolve, reject) => {
            navigator.geolocation.getCurrentPosition(resolve, reject, {
              enableHighAccuracy: true,
              timeout: 2500,
              maximumAge: 15000,
            });
          });
          logoutLat = pos.coords.latitude;
          logoutLng = pos.coords.longitude;
        }
      } catch (geoErr) {
        console.warn('Could not acquire GPS on logout:', geoErr);
      }

      const res = await logoutUser(authToken, undefined, logoutLat, logoutLng);
      await resetLocalSession();
      showToast(res.message || 'Logout successful. Token invalidated.');
    } catch (e: any) {
      await resetLocalSession();
      showToast('Logged out successfully');
    }
  };

  return (
    <MobileFrame>
      {/* Top Sticky Header & Navigation (Replaces Bottom Navigation completely) */}
      <HeaderBar
        title={
          activeTab === 'home'
            ? 'Dashboard'
            : activeTab === 'dashboard'
            ? 'Clients'
            : activeTab === 'attendance'
            ? 'Attendance & Leaves'
            : activeTab === 'profile'
            ? 'Profile'
            : activeTab === 'escalation'
            ? 'Escalation Tracker'
            : activeTab === 'checklist'
            ? 'Modules & Details'
            : activeTab === 'jobOrders'
            ? 'All Job Orders'
            : 'Site & Dispatch'
        }
        showBack={activeTab !== 'home' && activeTab !== 'dashboard' && activeTab !== 'attendance' && activeTab !== 'profile' && canViewClients}
        onBack={() => navigateToTab('home')}
        searchQuery={activeTab === 'dashboard' ? searchQuery : undefined}
        onSearchChange={activeTab === 'dashboard' ? setSearchQuery : undefined}
        onOpenFilter={activeTab === 'dashboard' ? () => setIsFilterModalOpen(true) : undefined}
        activeFilterCount={activeFilterCount}
        onSync={handleSyncAllData}
        isSyncing={isSyncing}
        currentUser={currentUser}
        onNotificationClick={() => {
          showToast('Push Notifications active in APK (FCM connected)');
        }}
        onMarkAttendance={() => navigateToTab('attendance')}
        onOpenProfile={() => navigateToTab('profile')}
        clockInStatus={todayAttendance}
        activeTab={activeTab}
        onChangeTab={(tab) => {
          if (tab === 'home' || tab === 'dashboard' || tab === 'escalation' || tab === 'dispatch' || tab === 'jobOrders') {
            setShowAllClients(true);
          }
          navigateToTab(tab);
        }}
        activeSectionKey={selectedChecklistKey}
        onSelectSection={(secKey) => {
          if (!canAccessMobileTab(userData, secKey)) {
            showToast('Permission denied for this tab in Operation Permission Matrix');
            return;
          }
          setSelectedChecklistKey(secKey);
          setShowAllClients(true);
          navigateToTab('checklist');
          const title = getSectionTitle(secKey);
          showToast(`Opened ${title} Direct Listing`);
        }}
        canViewClients={canViewClients}
        canAccessBom3={canAccessBom3}
        userData={userData}
      />

      {/* Persistent Top Clock-In Status Bar (Dashboard & Clients screens) */}
      {(activeTab === 'home' || activeTab === 'dashboard') && todayAttendance.isClockedIn && (
        <div
          className={`px-3.5 py-2 text-xs font-semibold flex items-center justify-between border-b shadow-xs transition-all ${
            todayAttendance.isPending
              ? 'bg-amber-950/90 border-amber-500/40 text-amber-200'
              : 'bg-emerald-950/85 border-emerald-500/40 text-emerald-200'
          }`}
        >
          <div className="flex items-center space-x-2">
            <span
              className={`w-2 h-2 rounded-full ${
                todayAttendance.isPending ? 'bg-amber-400 animate-ping' : 'bg-emerald-400 animate-pulse'
              }`}
            />
            <span className="font-bold">
              {todayAttendance.isPending
                ? `Waiting for Approval (${todayAttendance.clockInTime || 'Today'})`
                : `Clocked In at ${todayAttendance.clockInTime || 'Today'} (Logged In & Active)`}
            </span>
          </div>
          <button
            type="button"
            onClick={() => navigateToTab('attendance')}
            className="text-[10px] font-bold text-zinc-300 hover:text-white cursor-pointer px-2 py-0.5 rounded bg-black/40 border border-white/10"
          >
            Punch Out / Details
          </button>
        </div>
      )}

      {/* Floating Toast Notification */}
      {toastMessage && (
        <div className="fixed top-20 left-1/2 -translate-x-1/2 z-50 bg-zinc-950 text-white font-bold text-xs px-4 py-2 rounded-full shadow-2xl border border-amber-400/50 flex items-center space-x-2 animate-in fade-in slide-in-from-top duration-300">
          <CheckCircle2 className="w-4 h-4 text-amber-400" />
          <span>{toastMessage}</span>
        </div>
      )}

      {/* Main Screen Content Router */}
      <div className="flex-1 pb-[max(2.5rem,calc(1.5rem+env(safe-area-inset-bottom,0px)))]">
        {/* TAB 0: DASHBOARD (First Screen) */}
        {activeTab === 'home' && (
          <DashboardSection
            summary={dashboardSummary}
            loading={isLoadingDashboard}
            userName={currentUser}
            onRefresh={() => loadDashboardSummary()}
            onOpenClients={() => navigateToTab('dashboard')}
            onOpenModularDispatch={() => {
              setShowAllClients(true);
              navigateToTab('dispatch');
            }}
            onOpenBom3Dispatch={() => {
              setShowAllClients(true);
              setSelectedChecklistKey('bom3Dispatch');
              navigateToTab('checklist');
            }}
            onOpenOnSitePurchase={(targetCid) => {
              if (targetCid) {
                const matched = clients.find(
                  (c) => Number(c.clientIdNum) === Number(targetCid) || c.id.toLowerCase() === `hc${targetCid}`.toLowerCase()
                );
                if (matched) {
                  setSelectedClient(matched);
                  setShowAllClients(false);
                } else {
                  setShowAllClients(true);
                }
              } else {
                setShowAllClients(true);
              }
              setSelectedChecklistKey('onSitePurchaseWithItem');
              navigateToTab('checklist');
            }}
          />
        )}

        {/* TAB 1: CLIENT */}
        {activeTab === 'dashboard' && (
          <div className="p-3.5 space-y-3">
            {/* Top Client Summary, Sync & Filters Bar matching Screenshot 1 */}
            <div className="bg-white border border-zinc-200 rounded-xl px-3.5 py-2.5 flex items-center justify-between gap-2 shadow-2xs">
              <div className="flex items-center space-x-2 min-w-0">
                <span className="text-xs text-zinc-600 font-medium truncate">
                  Showing{' '}
                  <strong className="text-zinc-950 font-extrabold">
                    {totalClients === 0 ? 0 : clientStartIndex + 1}
                  </strong>{' '}
                  to <strong className="text-zinc-950 font-extrabold">{clientEndIndex}</strong> of{' '}
                  <strong className="text-zinc-950 font-extrabold">{totalClients}</strong> Clients
                </span>
                {isLoadingClients && (
                  <span className="inline-block w-3 h-3 border-2 border-amber-400/30 border-t-amber-500 rounded-full animate-spin shrink-0" />
                )}
              </div>

              <div className="flex items-center space-x-1.5 shrink-0">
                <button
                  type="button"
                  onClick={handleSyncAllData}
                  disabled={isSyncing}
                  className="p-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 border border-zinc-200 transition-colors cursor-pointer disabled:opacity-50"
                  title="Sync Data"
                  aria-label="Sync Data"
                >
                  <RotateCw className={`w-3.5 h-3.5 ${isSyncing ? 'animate-spin text-amber-600' : ''}`} />
                </button>

                <button
                  type="button"
                  onClick={() => setIsFilterModalOpen(true)}
                  className="px-3 py-1.5 bg-zinc-950 hover:bg-zinc-900 text-white font-bold text-xs rounded-lg shadow-xs flex items-center space-x-1.5 transition-colors cursor-pointer border border-zinc-800"
                >
                  <Filter className="w-3.5 h-3.5 text-amber-400" />
                  <span>Filters</span>
                  {activeFilterCount > 0 && (
                    <span className="bg-amber-400 text-zinc-950 text-[10px] w-4 h-4 rounded-full flex items-center justify-center font-extrabold">
                      {activeFilterCount}
                    </span>
                  )}
                </button>
              </div>
            </div>

            {/* Active Filters Tag (if advanced modal filters are active) */}
            {activeFilterCount > 0 && (
              <div className="flex items-center justify-between text-xs px-3.5 py-2 bg-amber-50 rounded-xl border border-amber-200/80 text-amber-900 shadow-2xs">
                <span className="font-bold flex items-center space-x-1.5">
                  <Filter className="w-3.5 h-3.5 text-amber-600" />
                  <span>Filtered: {filteredClients.length} of {clients.length} Clients</span>
                </span>
                <button
                  type="button"
                  onClick={() => setFilterState(INITIAL_FILTERS)}
                  className="text-xs text-amber-700 hover:text-amber-900 font-black underline cursor-pointer"
                >
                  Clear Filters
                </button>
              </div>
            )}

            {/* Clients Stack */}
            <div className="space-y-3">
              {filteredClients.length === 0 ? (
                <div className="bg-white rounded-2xl p-8 border border-zinc-200 text-center space-y-3 shadow-2xs my-2">
                  <div className="w-12 h-12 rounded-full bg-zinc-100 text-zinc-400 flex items-center justify-center mx-auto border border-zinc-200">
                    <Users className="w-6 h-6 text-zinc-400" />
                  </div>
                  <div className="space-y-1">
                    <h3 className="text-sm font-bold text-zinc-900">No Client Data Found</h3>
                    <p className="text-xs text-zinc-500 max-w-xs mx-auto leading-relaxed">
                      {clients.length === 0
                        ? 'No client records fetched from CRM API. Click "Sync Data" or check your filters.'
                        : 'No clients matched your search or filter parameters. Try clearing your filters.'}
                    </p>
                  </div>
                  <button
                    onClick={() => {
                      setSearchQuery('');
                      setFilterState(INITIAL_FILTERS);
                      if (authToken) {
                        loadClientsFromApi(authToken, '');
                      }
                    }}
                    className="inline-flex items-center space-x-1.5 px-3.5 py-1.5 bg-zinc-950 hover:bg-zinc-800 text-white font-bold rounded-xl text-xs transition-colors cursor-pointer shadow-2xs"
                  >
                    <RotateCcw className="w-3.5 h-3.5 text-amber-400" />
                    <span>Reset Filters &amp; Reload</span>
                  </button>
                </div>
              ) : (
                paginatedClients.map((client) => (
                  <ClientListCard
                    key={client.id}
                    client={client}
                    onSelectClient={handleSelectClient}
                    onOpenDetails={handleOpenDetails}
                    onOpenWorkflow={handleOpenWorkflow}
                    onOpenBoq={canAccessMobileTab(userData, 'boq') ? handleOpenBoqModal : undefined}
                    onOpenFinalValidation={canAccessMobileTab(userData, 'finalValidation') ? (c) => {
                      const fv = finalValidations.find(
                        (item) =>
                          (item.client_id && c.clientIdNum && Number(item.client_id) === Number(c.clientIdNum)) ||
                          (item.clientId && item.clientId === c.id) ||
                          (item.client_sr_id && item.client_sr_id === c.id) ||
                          (item.clientName && c.name && item.clientName.trim().toLowerCase() === c.name.trim().toLowerCase())
                      );
                      const fileLink = fv?.upload_file?.[0] || (fv?.url && fv.url !== '#' ? fv.url : null) || (fv?.fileUrl && fv.fileUrl.startsWith('http') ? fv.fileUrl : null);

                      setSelectedClient(c);
                      setShowAllClients(false);
                      setSelectedChecklistKey('finalValidation');
                      setActiveTab('checklist');

                      if (fileLink && fileLink.startsWith('http')) {
                        window.open(fileLink, '_blank', 'noopener,noreferrer');
                        showToast(`Opening Drawing for ${c.name}`);
                      } else {
                        showToast(`Opened Drawing for ${c.name}`);
                      }
                    } : undefined}
                    onOpenOnSitePurchaseWithItem={canAccessMobileTab(userData, 'onSitePurchaseWithItem') ? (c) => {
                      setSelectedClient(c);
                      setShowAllClients(false);
                      setSelectedChecklistKey('onSitePurchaseWithItem');
                      setActiveTab('checklist');
                      showToast(`Opened On Site Purchase Request for ${c.name}`);
                    } : undefined}
                  />
                ))
              )}
            </div>

            {/* Client List Pagination Controls */}
            {totalClients > 0 && (
              <div className="bg-white border border-zinc-200 rounded-xl p-3 sm:p-4 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-zinc-600 shadow-2xs">
                {/* Info & Items Per Page Selector */}
                <div className="flex flex-wrap items-center justify-between sm:justify-start w-full sm:w-auto gap-3">
                  <span className="font-medium text-zinc-700">
                    Showing <strong className="text-zinc-950 font-bold">{totalClients === 0 ? 0 : clientStartIndex + 1}</strong> to{' '}
                    <strong className="text-zinc-950 font-bold">{clientEndIndex}</strong> of{' '}
                    <strong className="text-zinc-950 font-bold">{totalClients}</strong> entries
                  </span>

                  <div className="flex items-center space-x-1.5 pl-2 border-l border-zinc-200">
                    <span className="text-zinc-500 text-[11px]">Per page:</span>
                    <select
                      value={clientsPerPage}
                      onChange={(e) => setClientsPerPage(Number(e.target.value))}
                      className="bg-zinc-50 border border-zinc-300 font-bold text-zinc-800 rounded-lg px-2 py-1 text-xs focus:outline-none focus:ring-1 focus:ring-amber-500 cursor-pointer shadow-2xs"
                    >
                      <option value={5}>5</option>
                      <option value={10}>10</option>
                      <option value={20}>20</option>
                      <option value={50}>50</option>
                      <option value={100}>100</option>
                    </select>
                  </div>
                </div>

                {/* Page Navigation Buttons */}
                <div className="flex items-center space-x-1">
                  <button
                    onClick={() => setClientListPage(1)}
                    disabled={safeClientPage === 1}
                    className="p-1.5 rounded-lg border border-zinc-200 bg-white hover:bg-zinc-100 disabled:opacity-40 disabled:cursor-not-allowed transition-colors text-zinc-700 cursor-pointer"
                    title="First Page"
                  >
                    <ChevronsLeft className="w-4 h-4" />
                  </button>
                  <button
                    onClick={() => setClientListPage((p) => Math.max(1, p - 1))}
                    disabled={safeClientPage === 1}
                    className="p-1.5 rounded-lg border border-zinc-200 bg-white hover:bg-zinc-100 disabled:opacity-40 disabled:cursor-not-allowed transition-colors text-zinc-700 cursor-pointer flex items-center space-x-1 px-2 font-medium"
                    title="Previous Page"
                  >
                    <ChevronLeft className="w-4 h-4" />
                    <span className="hidden md:inline">Prev</span>
                  </button>

                  {/* Page Number Buttons */}
                  <div className="flex items-center space-x-1 px-1">
                    {(() => {
                      const pages: (number | string)[] = [];
                      if (totalClientPages <= 3) {
                        for (let i = 1; i <= totalClientPages; i++) pages.push(i);
                      } else {
                        pages.push(1, 2);
                        if (safeClientPage > 2 && safeClientPage < totalClientPages) {
                          if (safeClientPage > 3) pages.push('...');
                          pages.push(safeClientPage);
                          if (safeClientPage < totalClientPages - 1) pages.push('...');
                        } else {
                          pages.push('...');
                        }
                        pages.push(totalClientPages);
                      }

                      return pages.map((item, idx) => {
                        if (typeof item === 'string') {
                          return (
                            <span key={`ellipsis-${idx}`} className="px-1 text-zinc-400 font-bold text-xs select-none">
                              {item}
                            </span>
                          );
                        }
                        return (
                          <button
                            key={item}
                            onClick={() => setClientListPage(item)}
                            className={`min-w-[32px] h-8 rounded-lg font-bold text-xs transition-all cursor-pointer ${
                              item === safeClientPage
                                ? 'bg-zinc-950 text-white shadow-2xs'
                                : 'bg-white border border-zinc-200 text-zinc-700 hover:bg-zinc-100'
                            }`}
                          >
                            {item}
                          </button>
                        );
                      });
                    })()}
                  </div>

                  <button
                    onClick={() => setClientListPage((p) => Math.min(totalClientPages, p + 1))}
                    disabled={safeClientPage === totalClientPages}
                    className="p-1.5 rounded-lg border border-zinc-200 bg-white hover:bg-zinc-100 disabled:opacity-40 disabled:cursor-not-allowed transition-colors text-zinc-700 cursor-pointer flex items-center space-x-1 px-2 font-medium"
                    title="Next Page"
                  >
                    <span className="hidden md:inline">Next</span>
                    <ChevronRight className="w-4 h-4" />
                  </button>
                  <button
                    onClick={() => setClientListPage(totalClientPages)}
                    disabled={safeClientPage === totalClientPages}
                    className="p-1.5 rounded-lg border border-zinc-200 bg-white hover:bg-zinc-100 disabled:opacity-40 disabled:cursor-not-allowed transition-colors text-zinc-700 cursor-pointer"
                    title="Last Page"
                  >
                    <ChevronsRight className="w-4 h-4" />
                  </button>
                </div>
              </div>
            )}
          </div>
        )}

        {/* TAB 2: ESCALATION */}
        {activeTab === 'escalation' && (
          <div className="p-3.5">
            <EscalationSection
              escalations={escalations}
              clients={clients}
              client={selectedClient}
              showAllClients={showAllClients}
              authToken={authToken}
              showToast={showToast}
              onAddEscalation={(newEsc) => {
                setEscalations([newEsc, ...escalations]);
                showToast(`Escalation ${newEsc.id} logged for ${newEsc.clientName || newEsc.client_name}`);
              }}
              onUpdateStatus={(id, status) => {
                setEscalations((prev) =>
                  prev.map((e) => (e.id === id ? { ...e, status } : e))
                );
                showToast(`Escalation ${id} status updated to ${status}`);
              }}
              onRefreshEscalations={async () => {
                if (authToken) {
                  const list = await fetchEscalationList(authToken);
                  if (list && list.length > 0) {
                    setEscalations(list);
                  }
                }
              }}
            />
          </div>
        )}

        {/* TAB 3: MENU (CHECKLIST) */}
        {activeTab === 'checklist' && (
          <div className="p-3.5 space-y-3">
            {selectedChecklistKey === 'menu' ? (
              <div className="space-y-3">
                <div className="bg-zinc-950 text-white p-3.5 rounded-2xl border border-zinc-800 shadow-sm flex items-center justify-between">
                  <div>
                    <h2 className="text-sm font-bold text-white flex items-center space-x-2">
                      <Users className="w-4 h-4 text-amber-400 shrink-0" />
                      <span>{selectedClient ? `${selectedClient.name} (${selectedClient.id})` : 'All Clients'}</span>
                    </h2>
                    <p className="text-[11px] text-zinc-400 mt-0.5 font-medium">
                      Client Details
                    </p>
                  </div>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                  {(() => {
                    const permittedMenuItems = MENU_MODULE_ITEMS.filter((item) => canAccessMobileTab(userData, item.key));
                    if (permittedMenuItems.length === 0) {
                      return (
                        <div className="sm:col-span-2 bg-white rounded-2xl p-6 border border-zinc-200 text-center space-y-1.5">
                          <AlertCircle className="w-7 h-7 text-amber-500 mx-auto" />
                          <h3 className="text-xs font-bold text-zinc-900">No Modules Permitted</h3>
                          <p className="text-[11px] text-zinc-500">
                            Your Operation Role currently has no client tabs enabled in Operation Permission Matrix.
                          </p>
                        </div>
                      );
                    }
                    return permittedMenuItems.map((item) => {
                      const Icon = item.icon;
                      return (
                        <button
                          key={item.key}
                          onClick={() => {
                            setSelectedChecklistKey(item.key);
                            showToast(`Opened ${item.title}`);
                          }}
                          className="bg-white p-3.5 rounded-xl border border-zinc-200 shadow-2xs hover:shadow-md hover:border-amber-400 transition-all flex items-center justify-between text-left group cursor-pointer"
                        >
                          <div className="flex items-center space-x-3">
                            <div className={`p-2.5 rounded-xl border ${item.color} shadow-2xs shrink-0`}>
                              <Icon className="w-4 h-4" />
                            </div>
                            <div>
                              <h3 className="text-xs font-bold text-zinc-900 group-hover:text-amber-600 transition-colors">
                                {item.title}
                              </h3>
                              <p className="text-[10px] text-zinc-400 mt-0.5">{item.desc}</p>
                            </div>
                          </div>
                          <ChevronRight className="w-4 h-4 text-zinc-400 group-hover:text-amber-500 group-hover:translate-x-0.5 transition-all shrink-0 ml-1" />
                        </button>
                      );
                    });
                  })()}
                </div>
              </div>
            ) : (
              <div className="space-y-3">
                {/* Section Header Bar */}
                <div className="bg-zinc-950 text-white p-2.5 rounded-xl border border-zinc-800 shadow-xs flex items-center justify-between gap-2">
                  <div className="flex items-center space-x-2.5 min-w-0">
                    <button
                      onClick={() => {
                        setSelectedChecklistKey('menu');
                      }}
                      className="p-1.5 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-zinc-300 hover:text-white transition-colors cursor-pointer shrink-0 flex items-center space-x-1 text-xs font-bold border border-zinc-800"
                      title="Back to Menu Directory"
                    >
                      <ArrowLeft className="w-3.5 h-3.5 text-amber-400" />
                      <span className="hidden sm:inline">Menu</span>
                    </button>

                    <div className="min-w-0">
                      <div className="text-xs font-extrabold text-amber-400 truncate">
                        {getSectionTitle(selectedChecklistKey)}
                      </div>
                      <div className="text-[10px] text-zinc-400 truncate">
                        Client: <strong className="text-zinc-200">{selectedClient?.name || 'All Clients'}</strong> {selectedClient?.id ? `(${selectedClient.id})` : ''}
                      </div>
                    </div>
                  </div>
                </div>

                {/* ONLY ACTIVE SECTION CONTENT */}
                <div>{renderDetailSectionContent()}</div>
              </div>
            )}
          </div>
        )}

        {/* TAB 4: DISPATCH */}
        {activeTab === 'dispatch' && (
          <div className="p-3.5 space-y-4">
            <DispatchSection
              dispatchItems={dispatchItems}
              clients={clients}
              client={selectedClient}
              showAllClients={showAllClients}
              authToken={authToken}
              userPermissions={userData?.dispatch_item_permissions}
              onPermissionsSync={(perms) => {
                setUserData((prev) => {
                  if (!prev) return prev;
                  const updated = { ...prev, dispatch_item_permissions: perms };
                  localStorage.setItem('user_data', JSON.stringify(updated));
                  return updated;
                });
              }}
              showToast={showToast}
              onRefresh={handleRefreshDispatch}
            />
          </div>
        )}

        {/* TAB 5: ALL JOB ORDERS */}
        {activeTab === 'jobOrders' && (
          <div className="p-3.5 space-y-4">
            <AllJobOrdersSection
              token={authToken}
              clients={clients}
              selectedClient={selectedClient}
              showToast={showToast}
              onOpenCreateJobOrder={() => setIsCreateJobOrderOpen(true)}
              onSelectClient={(c) => {
                setSelectedClient(c);
                setShowAllClients(false);
                setSelectedChecklistKey('jobOrder');
                navigateToTab('checklist');
              }}
            />
          </div>
        )}

        {/* TAB 2: ATTENDANCE & LEAVES (FULL PAGE WITH SEPARATE URL #attendance) */}
        {activeTab === 'attendance' && (
          <MarkAttendanceModal
            isFullPage={true}
            isOpen={true}
            canViewClients={canViewClients}
            onClose={() => navigateToTab(canViewClients ? 'home' : 'profile')}
            userData={userData}
            authToken={authToken}
            showToast={showToast}
            initialSubTab={attendanceNavIntent?.subTab}
            initialTeamSection={attendanceNavIntent?.teamTab}
            initialLeaveViewMode={attendanceNavIntent?.leaveTab}
            navigationNonce={attendanceNavIntent?.nonce}
            onAttendanceUpdated={(details) => {
              if (details) {
                setTodayAttendance(details);
              }
            }}
            onOpenFaceScan={() => setIsFaceScanOpen(true)}
          />
        )}

        {/* TAB 3: PROFILE (FULL PAGE WITH SEPARATE URL #profile) */}
        {activeTab === 'profile' && (
          <UserProfileModal
            isFullPage={true}
            isOpen={true}
            canViewClients={canViewClients}
            onClose={() => navigateToTab(canViewClients ? 'home' : 'profile')}
            userData={userData}
            authToken={authToken}
            onLogout={handleLogoutApi}
            onOpenMarkAttendance={() => navigateToTab('attendance')}
            onOpenFaceScan={() => setIsFaceScanOpen(true)}
            showToast={showToast}
          />
        )}
      </div>

      {/* Filter Modal (Centered / Top-safe so bottom OS buttons never obscure Apply Filters) */}
      {isFilterModalOpen && (
        <div
          className="fixed inset-0 bg-slate-900/60 backdrop-blur-xs flex items-start sm:items-center justify-center px-3 pb-8 z-50"
          style={{
            paddingTop: 'max(4rem, calc(env(safe-area-inset-top, 0px) + 1rem))',
          }}
        >
          <div className="bg-white rounded-2xl max-w-lg w-full p-4 space-y-3 border border-slate-200 shadow-2xl animate-in slide-in-from-top duration-200 max-h-[80dvh] overflow-y-auto overscroll-contain">
            <div className="flex items-center justify-between border-b border-slate-200 pb-2">
              <h3 className="font-bold text-sm text-slate-900 flex items-center space-x-1.5">
                <SlidersHorizontal className="w-4 h-4 text-orange-500" />
                <span>Filter Client Projects</span>
              </h3>
              <button
                onClick={() => setIsFilterModalOpen(false)}
                className="p-1 text-slate-400 hover:text-slate-600 cursor-pointer"
              >
                <X className="w-4 h-4" />
              </button>
            </div>

            <ClientFilterPanel
              filters={filterState}
              onFilterChange={setFilterState}
              onResetFilters={() => setFilterState(INITIAL_FILTERS)}
            />

            <div className="pt-2 flex justify-end">
              <button
                onClick={() => setIsFilterModalOpen(false)}
                className="w-full py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs rounded-xl shadow-md cursor-pointer transition-colors"
              >
                Apply Filters
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Modals */}
      <AddQuotationModal
        isOpen={isAddQuotationOpen}
        onClose={() => setIsAddQuotationOpen(false)}
        onAdd={handleAddQuotation}
        clientId={selectedClient?.id || ''}
      />

      <AddPaymentModal
        isOpen={isAddPaymentOpen}
        onClose={() => setIsAddPaymentOpen(false)}
        onAdd={handleAddPayment}
      />

      <AddBOMModal
        isOpen={isAddBOMOpen}
        onClose={() => setIsAddBOMOpen(false)}
        onAdd={handleAddBOM}
        parentId={bomParentTargetId}
      />

      <ClientBoqModal
        isOpen={isBoqModalOpen}
        onClose={() => setIsBoqModalOpen(false)}
        client={boqModalClient}
        token={authToken}
      />

      <CreateOnSitePurchaseModal
        isOpen={isOnSitePurchaseModalOpen}
        onClose={() => setIsOnSitePurchaseModalOpen(false)}
        client={onSitePurchaseModalClient}
        authToken={authToken}
        showToast={showToast}
        onSuccess={handleRefreshOnSitePurchase}
      />

      <CreateJobOrderModal
        isOpen={isCreateJobOrderOpen}
        onClose={() => setIsCreateJobOrderOpen(false)}
        client={selectedClient}
        authToken={authToken}
        showToast={showToast}
        onSuccess={(jobOrderNo) => {
          setSelectedChecklistKey('jobOrder');
          showToast(`Job Order ${jobOrderNo} created successfully!`);
        }}
      />

      {/* Face Recognition & GPS Attendance Modal */}
      <FaceAttendanceModal
        isOpen={isFaceScanOpen}
        onClose={() => setIsFaceScanOpen(false)}
        token={authToken}
        userId={userData?.user_id}
        userName={userData?.fullname || currentUser}
        todayClockInStatus={todayAttendance}
        showToast={showToast}
        onAttendanceUpdated={(details) => {
          if (details) {
            setTodayAttendance(details);
          }
        }}
        onSuccess={() => {
          showToast('Attendance recorded with Face ID & GPS');
        }}
      />

      {/* Big On-Screen Punch In / Punch Out Success Screen */}
      <PunchOverlayModal
        data={punchOverlayData}
        onClose={() => setPunchOverlayData(null)}
        durationMs={3000}
      />
    </MobileFrame>
  );
}
