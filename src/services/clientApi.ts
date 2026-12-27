import { ClientProject, PhaseType, QCDesignItem, EscalationItem, EscalationComment, FinalValidationItem, OnSitePurchaseItem, OnSitePurchaseRequestItem, OnSitePurchaseLineItem, OnSitePurchasePhoto, OnSitePurchaseFormRow, PurchaseItemCategory, PurchaseItemBrand, PurchaseItemCategoryResponse, PurchaseItemBrandResponse, LooseFurnitureItem, DispatchItem, DispatchItemPermissions, DispatchQuery, BOMRecord, ApiBoqItem, ApiBoqListResponse, ApiExecutionTask, ApiExecutionTimelineResponse, ApiUpdateTimelineTaskPayload, ApiUpdateTimelineResponse, LatestBoqForJobOrderResponse, CreateJobOrderResponse, ClientJobOrdersResponse, AppJobOrder, BoqItemForJobOrder, BOM3MediaFile, BOM3DispatchDataResponse, MOMItem, CivilDrawing, MobileDashboardSummaryData } from '../types';
import { isMobileApkEnvironment } from './authApi';
import { getStoredAuthToken } from '../utils/sessionPersistence';

export interface ApiAssignedTeamMember {
  role: string;
  name: string;
}

export interface ApiClientItem {
  client_id: number;
  client_sr_id: string;
  name: string;
  email: string | null;
  mobile: string | null;
  sales_person_name: string | null;
  customer_group: string | null;
  date_added: string | null;
  freeze_boq_amount: number | null;
  total_paid: number | null;
  payment_percentage: number | null;
  required_percentage: number | null;
  payment_alert: string | null;
  handover_status: string | null;
  handover_remark: string | null;
  handover_request_date: string | null;
  validation_date?: string | null;
  site_validation_date?: string | null;
  current_phase: number | null;
  escalation_status: string | null;
  assigned_team: ApiAssignedTeamMember[] | null;
}

export interface ApiClientListResponse {
  status: boolean;
  message: string;
  page?: number;
  limit?: number;
  total?: number;
  data?: ApiClientItem[];
  client_access?: number;
  can_view_clients?: boolean;
}

export interface ClientListFilters {
  page?: number;
  limit?: number;
  search?: string;
  payment_filter?: string;
  kt_meeting_from?: string;
  kt_meeting_to?: string;
  dispatch_date_from?: string;
  dispatch_date_to?: string;
  hand_over_request_date_from?: string;
  hand_over_request_date_to?: string;
}

const DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/Client/clientList';
const CLOUD_PROXY_URL = 'https://ais-pre-p4l3km6ranu5hkwm757tro-734024418090.asia-southeast1.run.app/crm-api/mobileapi/Client/clientList';
const PROXY_URL = '/crm-api/mobileapi/Client/clientList';

export function mapApiClientToClientProject(item: ApiClientItem): ClientProject {
  if (!item || typeof item !== 'object') {
    return {
      id: 'HC-000',
      clientIdNum: 0,
      name: 'Unknown Client',
      date: 'N/A',
      salesManager: 'N/A',
      assignedTeam: { designer: 'Not Assigned', projectManager: 'Not Assigned' },
      ktRequest: { status: 'NA', date: 'NA' },
      validationDate: 'N/A',
      phase: 'Phase 1',
      overallProgress: 0,
      freezeBOQAmount: 0,
      amountReceived: 0,
    };
  }

  const assignedTeamList = Array.isArray(item.assigned_team) ? item.assigned_team : [];

  const designers = assignedTeamList
    .filter((t) => t && typeof t.role === 'string' && t.role.toLowerCase().includes('design'))
    .map((t) => (t && t.name) || '')
    .filter(Boolean)
    .join(', ');

  const projectManagers = assignedTeamList
    .filter((t) => t && typeof t.role === 'string' && t.role.toLowerCase().includes('manager'))
    .map((t) => (t && t.name) || '')
    .filter(Boolean)
    .join(', ');

  let phaseStr: PhaseType = 'Phase 1';
  if (item.current_phase === 2 || (item.current_phase as any) === '2') phaseStr = 'Phase 2';
  else if (item.current_phase === 3 || (item.current_phase as any) === '3') phaseStr = 'Phase 3';
  else if (item.current_phase === 4 || (item.current_phase as any) === '4') phaseStr = 'Phase 4';

  let ktStatus: 'Accepted' | 'Pending' | 'Rejected' | 'NA' = 'NA';
  const rawHoStatus = String(item.handover_status || '').trim().toLowerCase();
  if (rawHoStatus === 'approved' || rawHoStatus === 'accepted') {
    ktStatus = 'Accepted';
  } else if (rawHoStatus === 'reject' || rawHoStatus === 'rejected') {
    ktStatus = 'Rejected';
  } else if (rawHoStatus) {
    ktStatus = 'Pending';
  }

  const resolvedValidationDate =
    item.validation_date !== undefined || item.site_validation_date !== undefined
      ? item.validation_date || item.site_validation_date || 'N/A'
      : item.handover_request_date || 'N/A';

  return {
    id: item.client_sr_id || (item.client_id ? `HC${item.client_id}` : 'HC-000'),
    clientIdNum: typeof item.client_id === 'number' ? item.client_id : parseInt(String(item.client_id || 0), 10),
    name: item.name || 'Unnamed Client',
    date: item.date_added || 'N/A',
    salesManager: item.sales_person_name || 'N/A',
    assignedTeam: {
      designer: designers || 'Not Assigned',
      projectManager: projectManagers || 'Not Assigned',
    },
    ktRequest: {
      status: ktStatus,
      date: item.handover_request_date || 'NA',
    },
    validationDate: resolvedValidationDate,
    phase: phaseStr,
    email: item.email || undefined,
    mobile: item.mobile || undefined,
    overallProgress: item.payment_percentage ? Math.round(Number(item.payment_percentage)) : 0,
    activeSubPhase: item.escalation_status && item.escalation_status !== 'None' ? item.escalation_status : undefined,
    freezeBOQAmount: item.freeze_boq_amount || 0,
    amountReceived: item.total_paid || 0,
  };
}

export function notifySessionExpired(message?: string) {
  // Auto-logout disabled: users stay logged in across iOS/Android until explicit logout.
  if (message) {
    console.warn('Auth notice (non-fatal, staying logged in):', message);
  }
}

export function isTokenError(msg: string): boolean {
  if (!msg) return false;
  const lower = msg.toLowerCase();
  return (
    (lower.includes('invalid') && lower.includes('token')) ||
    (lower.includes('token') && (lower.includes('expired') || lower.includes('missing') || lower.includes('empty') || lower.includes('invalid') || lower.includes('not found'))) ||
    lower.includes('authorization header missing') ||
    lower.includes('authorization token missing') ||
    lower.includes('unauthorized') ||
    lower.includes('unauthenticated') ||
    lower.includes('session expired') ||
    lower.includes('logged in from another') ||
    lower.includes('account logged in elsewhere') ||
    lower.includes('session invalidated')
  );
}

export function checkAndNotifyTokenError(data: any): boolean {
  if (!data) return false;
  const msg = (typeof data.message === 'string' ? data.message : (typeof data.error === 'string' ? data.error : ''));
  const isFail = data.status === false || data.status === 401 || data.code === 401 || data.success === false;

  if (isFail && msg && isTokenError(msg)) {
    console.warn('Authentication/Token notice from API (keeping local session active):', msg);
    return true;
  }
  return false;
}

async function safeParseJson<T>(res: Response): Promise<T | null> {
  if (res.status === 401) {
    console.warn('HTTP 401 Unauthorized (keeping local session active)');
    return null;
  }
  try {
    const text = await res.text();
    if (!text || (!text.trim().startsWith('{') && !text.trim().startsWith('['))) {
      console.warn('Received non-JSON response:', text.slice(0, 150));
      return null;
    }
    const parsed = JSON.parse(text) as T;
    const isTokenErr = checkAndNotifyTokenError(parsed);
    if (isTokenErr) {
      return null;
    }
    return parsed;
  } catch (e) {
    console.warn('Error parsing JSON:', e);
    return null;
  }
}

export function getEffectiveTokenAndUserId(providedToken?: string): { token: string; userId: string } {
  let token = providedToken || '';
  let userId = '';

  if (!token) {
    token = getStoredAuthToken();
  }

  if (typeof localStorage !== 'undefined') {
    const rawUserData = localStorage.getItem('user_data');
    if (rawUserData) {
      try {
        const u = JSON.parse(rawUserData);
        userId = String(u.user_id || u.id || '');
        if (!token) {
          token = String(u.token || u.auth_token || u.access_token || u.user_id || '');
        }
      } catch (e) { }
    }
  }

  return { token, userId };
}

async function fetchCrmEndpoint<T>(
  directUrl: string,
  proxyUrl: string,
  providedToken: string,
  payloadObj: Record<string, any> = {}
): Promise<T | null> {
  const { token, userId } = getEffectiveTokenAndUserId(providedToken);
  const fullPayload: Record<string, any> = {
    token,
    user_id: userId,
    ...payloadObj,
  };

  const jsonBody = JSON.stringify(fullPayload);

  const urlParams = new URLSearchParams();
  for (const [k, v] of Object.entries(fullPayload)) {
    if (v !== undefined && v !== null) {
      urlParams.append(k, String(v));
    }
  }

  const formData = new FormData();
  for (const [k, v] of Object.entries(fullPayload)) {
    if (v !== undefined && v !== null) {
      formData.append(k, String(v));
    }
  }

  const baseHeaders: Record<string, string> = {
    'Accept': 'application/json',
  };

  if (token) {
    baseHeaders['Authorization'] = token.startsWith('Bearer ') ? token : `Bearer ${token}`;
    baseHeaders['token'] = token;
    baseHeaders['X-Api-Token'] = token;
  }

  const isApk = isMobileApkEnvironment();
  const urls = isApk ? [directUrl] : [proxyUrl, directUrl];

  for (const url of urls) {
    if (!url) continue;
    if (!token && !getStoredAuthToken()) return null;

    // 1. Try JSON Body
    try {
      const headers = { ...baseHeaders, 'Content-Type': 'application/json' };
      const res = await fetch(url, { method: 'POST', headers, body: jsonBody });
      const data = await safeParseJson<T>(res);
      if (data && (data as any).status !== false) return data;
    } catch (e) {
      console.warn(`JSON fetch from ${url} failed:`, e);
    }

    // 2. Try x-www-form-urlencoded
    try {
      const headers = { ...baseHeaders, 'Content-Type': 'application/x-www-form-urlencoded' };
      const res = await fetch(url, { method: 'POST', headers, body: urlParams.toString() });
      const data = await safeParseJson<T>(res);
      if (data && (data as any).status !== false) return data;
    } catch (e) {
      console.warn(`Form fetch from ${url} failed:`, e);
    }

    // 3. Try FormData
    try {
      const res = await fetch(url, { method: 'POST', headers: baseHeaders, body: formData });
      const data = await safeParseJson<T>(res);
      if (data && (data as any).status !== false) return data;
    } catch (e) {
      console.warn(`FormData fetch from ${url} failed:`, e);
    }

    // 4. Try GET with query params
    try {
      const queryString = urlParams.toString();
      const getUrl = queryString ? `${url}?${queryString}` : url;
      const res = await fetch(getUrl, { method: 'GET', headers: baseHeaders });
      const data = await safeParseJson<T>(res);
      if (data && (data as any).status !== false) return data;
    } catch (e) {
      console.warn(`GET fetch from ${url} failed:`, e);
    }
  }

  return null;
}


export async function fetchClientList(
  providedToken: string,
  filters: ClientListFilters = {}
): Promise<ApiClientListResponse> {
  const { token, userId } = getEffectiveTokenAndUserId(providedToken);

  const payload: Record<string, any> = {
    page: filters.page || 1,
    limit: filters.limit || 50,
    search: filters.search || '',
    token: token,
    user_id: userId,
    ...filters,
  };

  const jsonBody = JSON.stringify(payload);

  const urlParams = new URLSearchParams();
  for (const [k, v] of Object.entries(payload)) {
    if (v !== undefined && v !== null) {
      urlParams.append(k, String(v));
    }
  }

  const formData = new FormData();
  for (const [k, v] of Object.entries(payload)) {
    if (v !== undefined && v !== null) {
      formData.append(k, String(v));
    }
  }

  const baseHeaders: Record<string, string> = {
    'Accept': 'application/json',
  };

  if (token) {
    baseHeaders['Authorization'] = token.startsWith('Bearer ') ? token : `Bearer ${token}`;
    baseHeaders['token'] = token;
    baseHeaders['X-Api-Token'] = token;
  }

  const isApk = isMobileApkEnvironment();
  const targetUrls = isApk ? [DIRECT_URL] : [PROXY_URL, DIRECT_URL, CLOUD_PROXY_URL];

  for (const url of targetUrls) {
    if (!url) continue;
    if (!token && !getStoredAuthToken()) {
      return { status: false, message: 'Authentication required', data: [] };
    }

    // 1. Try JSON Body
    try {
      const headers = { ...baseHeaders, 'Content-Type': 'application/json' };
      const res = await fetch(url, { method: 'POST', headers, body: jsonBody });
      const data = await safeParseJson<ApiClientListResponse>(res);
      if (data && typeof data.status !== 'undefined' && data.status !== false) {
        return data;
      }
    } catch (e) {
      console.warn(`JSON fetch client list from ${url} failed:`, e);
    }

    // 2. Try x-www-form-urlencoded
    try {
      const headers = { ...baseHeaders, 'Content-Type': 'application/x-www-form-urlencoded' };
      const res = await fetch(url, { method: 'POST', headers, body: urlParams.toString() });
      const data = await safeParseJson<ApiClientListResponse>(res);
      if (data && typeof data.status !== 'undefined' && data.status !== false) {
        return data;
      }
    } catch (e) {
      console.warn(`Form fetch client list from ${url} failed:`, e);
    }

    // 3. Try FormData
    try {
      const res = await fetch(url, { method: 'POST', headers: baseHeaders, body: formData });
      const data = await safeParseJson<ApiClientListResponse>(res);
      if (data && typeof data.status !== 'undefined' && data.status !== false) {
        return data;
      }
    } catch (e) {
      console.warn(`FormData fetch client list from ${url} failed:`, e);
    }
  }

  return { status: false, message: 'CRM API client list response formatted as text', data: [] };
}

export async function fetchAllClientList(
  token: string,
  filters: ClientListFilters = {}
): Promise<ApiClientListResponse> {
  const initialLimit = filters.limit || 1000;
  let firstRes: ApiClientListResponse;

  try {
    firstRes = await fetchClientList(token, { ...filters, page: 1, limit: initialLimit });
  } catch (e) {
    console.warn('Failed to fetch initial client list page:', e);
    return { status: false, message: 'CRM API connecting...', data: [] };
  }

  if (!firstRes || !firstRes.status || !Array.isArray(firstRes.data)) {
    return firstRes || { status: false, message: 'Empty client dataset', data: [] };
  }

  let accumulated = [...firstRes.data];
  const totalRecords = typeof firstRes.total === 'number' ? firstRes.total : (firstRes as any).total_records || accumulated.length;
  const pageSize = firstRes.data.length;

  if (totalRecords > accumulated.length && pageSize > 0) {
    let currentPage = 1;
    const maxPages = Math.ceil(totalRecords / pageSize) + 2;

    while (accumulated.length < totalRecords && currentPage < maxPages) {
      currentPage++;
      try {
        const nextRes = await fetchClientList(token, {
          ...filters,
          page: currentPage,
          limit: pageSize,
        });

        if (nextRes && nextRes.status && Array.isArray(nextRes.data) && nextRes.data.length > 0) {
          const existingIds = new Set(accumulated.map((c) => c.client_id || c.client_sr_id));
          let addedCount = 0;
          for (const item of nextRes.data) {
            const key = item.client_id || item.client_sr_id;
            if (!existingIds.has(key)) {
              accumulated.push(item);
              existingIds.add(key);
              addedCount++;
            }
          }
          if (addedCount === 0) {
            break;
          }
        } else {
          break;
        }
      } catch (err) {
        console.warn(`Error fetching page ${currentPage} of client list:`, err);
        break;
      }
    }
  }

  return {
    ...firstRes,
    data: accumulated,
    total: accumulated.length,
  };
}

export interface ApiWorkflowPhaseItem {
  name: string;
  status: string;
}

export interface ApiWorkflowPhase {
  phase_number: number;
  title: string;
  status: string;
  items: ApiWorkflowPhaseItem[];
}

export interface ApiWorkflowMilestone {
  stage: string;
  percentage: number;
  amount: number;
  status: string;
}

export interface ApiWorkflow {
  current_active_phase: number;
  progress_percentage: number;
  phases: ApiWorkflowPhase[];
  milestones: ApiWorkflowMilestone[];
}

export interface ApiClientDetailData {
  client_id: number;
  client_sr_id: string;
  name: string;
  email: string | null;
  mobile: string | null;
  address: string | null;
  city: string | null;
  site_address: string | null;
  site_city: string | null;
  site_zipcode: string | null;
  client_hold: number;
  freeze_boq_amount: number | null;
  wd_boq_amount: number | null;
  discount_modular: number | null;
  discount_civil: number | null;
  amount_received: number | null;
  payment_mode: string | null;
  payment_plan: string | null;
  payment_screenshot: string | null;
  documents?: {
    aadhaar_front: string | null;
    aadhaar_back: string | null;
    pan_card: string | null;
  };
  sales_person?: {
    name: string;
    phone: string;
    email: string;
    manager_name: string;
  };
  workflow?: ApiWorkflow;
}

export interface ApiClientDetailResponse {
  status: boolean;
  message: string;
  data?: ApiClientDetailData;
}

const DETAIL_DIRECT_BASE = 'https://crm.hcinterior.in/mobileapi/Client/clientDetail';
const DETAIL_CLOUD_PROXY_BASE = 'https://ais-pre-p4l3km6ranu5hkwm757tro-734024418090.asia-southeast1.run.app/crm-api/mobileapi/Client/clientDetail';
const DETAIL_PROXY_BASE = '/crm-api/mobileapi/Client/clientDetail';

export async function fetchClientDetail(
  token: string,
  clientId: number | string
): Promise<ApiClientDetailResponse> {
  const directUrl = `${DETAIL_DIRECT_BASE}/${clientId}`;
  const cloudProxyUrl = `${DETAIL_CLOUD_PROXY_BASE}/${clientId}`;
  const proxyUrl = `${DETAIL_PROXY_BASE}/${clientId}`;

  const headers: Record<string, string> = {
    'Content-Type': 'application/json',
  };

  if (token) {
    headers['Authorization'] = token.startsWith('Bearer ') ? token : `Bearer ${token}`;
    headers['token'] = token;
    headers['X-Api-Token'] = token;
  }

  const payload = JSON.stringify({ client_id: clientId, token });
  const isApk = isMobileApkEnvironment();
  const urlPairs = isApk
    ? [
      { url: cloudProxyUrl, method: 'POST', body: payload },
      { url: cloudProxyUrl, method: 'GET' },
      { url: directUrl, method: 'POST', body: payload },
      { url: directUrl, method: 'GET' },
    ]
    : [
      { url: proxyUrl, method: 'POST', body: payload },
      { url: proxyUrl, method: 'GET' },
      { url: cloudProxyUrl, method: 'POST', body: payload },
      { url: directUrl, method: 'POST', body: payload },
    ];

  for (const pair of urlPairs) {
    try {
      const res = await fetch(pair.url, {
        method: pair.method,
        headers,
        body: pair.body,
      });
      const data = await safeParseJson<ApiClientDetailResponse>(res);
      if (data && typeof data.status !== 'undefined') {
        return data;
      }
    } catch (e) {
      console.warn(`${pair.method} detail on ${pair.url} failed:`, e);
    }
  }

  throw new Error('Failed to fetch client details from CRM API.');
}

export function mapApiItemToQCDesign(raw: any): QCDesignItem {
  const id = raw.id || raw.design_id || Math.random().toString();
  const clientId = raw.client_sr_id || (raw.client_id ? `HC${raw.client_id}` : raw.clientId || 'N/A');
  const clientName = raw.client_name || raw.clientName || 'N/A';

  let fileUrl = raw.fileUrl || raw.url || raw.upload_url || '';
  if (!fileUrl && Array.isArray(raw.upload_file) && raw.upload_file.length > 0) {
    fileUrl = raw.upload_file[0];
  }

  let fileName = raw.fileName || '';
  if (!fileName && fileUrl) {
    const parts = fileUrl.split('/');
    const lastPart = parts[parts.length - 1];
    fileName = lastPart && lastPart.includes('.') ? lastPart : `${clientName}_QC_Design.pdf`;
  } else if (!fileName) {
    fileName = `${clientName}_QC_Design.pdf`;
  }

  const isFinalVal =
    raw.is_final === 1 || raw.is_final === '1' || raw.isFinal === 'Yes' || raw.isFinal === 1 ? 'Yes' : 'No';

  return {
    id: id,
    design_id: raw.design_id || (typeof id === 'number' ? id : parseInt(id, 10) || undefined),
    client_id: raw.client_id,
    client_sr_id: raw.client_sr_id || clientId,
    client_name: clientName,
    clientName: clientName,
    clientId: clientId,
    design_type: raw.design_type || raw.designType || 'Modular Design',
    designType: raw.design_type || raw.designType || 'Modular Design',
    design_style: raw.design_style || raw.designStyle || 'Post Validation Design',
    designStyle: raw.design_style || raw.designStyle || 'Post Validation Design',
    is_final: raw.is_final ?? (isFinalVal === 'Yes' ? 1 : 0),
    isFinal: isFinalVal,
    status: raw.status || 'Pending',
    remark: raw.remark || raw.remarks || '',
    uploaded_by: raw.uploaded_by,
    uploaded_by_name: raw.uploaded_by_name || raw.uploadedBy || 'N/A',
    uploadedBy: raw.uploaded_by_name || raw.uploadedBy || 'N/A',
    created_at: raw.created_at || raw.date || '',
    date: raw.created_at || raw.date || new Date().toISOString(),
    upload_file: Array.isArray(raw.upload_file) ? raw.upload_file : fileUrl ? [fileUrl] : [],
    upload_url: raw.upload_url || fileUrl,
    url: fileUrl,
    fileName: fileName,
    fileUrl: fileUrl,
  };
}

export interface ApiQcDesignResponse {
  status: boolean;
  message?: string;
  data?: any;
}

const QC_DESIGN_DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/Client/qc_design';
const QC_DESIGN_PROXY_URL = '/crm-api/mobileapi/Client/qc_design';

export async function fetchQcDesignList(
  token: string,
  clientId?: string | number
): Promise<QCDesignItem[]> {
  const payloadObj: Record<string, any> = {};
  if (clientId) payloadObj.client_id = clientId;

  const rawResponse = await fetchCrmEndpoint<ApiQcDesignResponse>(
    QC_DESIGN_DIRECT_URL,
    QC_DESIGN_PROXY_URL,
    token,
    payloadObj
  );

  if (!rawResponse || !rawResponse.status) {
    console.warn('qc_design API response status is false or empty:', rawResponse?.message);
    return [];
  }

  let list: any[] = [];
  if (Array.isArray(rawResponse.data)) {
    list = rawResponse.data;
  } else if (rawResponse.data && Array.isArray(rawResponse.data.data)) {
    list = rawResponse.data.data;
  } else if (rawResponse.data && typeof rawResponse.data === 'object') {
    const possibleArray = Object.values(rawResponse.data).find((v) => Array.isArray(v));
    if (possibleArray && Array.isArray(possibleArray)) {
      list = possibleArray;
    }
  }

  return list.map(mapApiItemToQCDesign);
}

export function mapApiItemToEscalation(raw: any): EscalationItem {
  const id = raw.id || raw.escalation_id || Math.random().toString();
  const clientName = raw.client_name || raw.clientName || 'N/A';
  const clientId = raw.client_sr_id || (raw.client_id ? `HC${raw.client_id}` : raw.clientId || 'N/A');
  const description = raw.remark || raw.description || 'No description provided';
  const assignedTo = raw.assigned_to_name || raw.assignedTo || 'Unassigned';
  const raisedBy = raw.raised_by_name || 'N/A';
  const createdAt = raw.created_at || raw.createdAt || '';

  const commentsList: EscalationComment[] = Array.isArray(raw.comments)
    ? raw.comments.map((c: any) => ({
      id: c.id,
      escalation_id: c.escalation_id || id,
      user_id: c.user_id,
      user_name: c.user_name || 'User',
      comment: c.comment || '',
      created_at: c.created_at || '',
    }))
    : [];

  return {
    id,
    client_id: raw.client_id,
    client_name: clientName,
    client_sr_id: raw.client_sr_id || clientId,
    client_phone: raw.client_phone || '',
    raised_by: raw.raised_by,
    raised_by_name: raisedBy,
    assigned_to: raw.assigned_to,
    assigned_to_name: assignedTo,
    remark: raw.remark || description,
    status: raw.status || 'Open',
    created_at: createdAt,
    updated_at: raw.updated_at || null,
    comments: commentsList,
    total_comments: raw.total_comments ?? commentsList.length,

    // Backward compatibility UI fields
    clientId: clientId,
    clientName: clientName,
    category: raw.category || 'General Escalation',
    severity: raw.severity || (raw.status === 'Open' ? 'High' : 'Medium'),
    description: description,
    assignedTo: assignedTo,
    createdAt: createdAt,
  };
}

const ESCALATION_DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/Client/esclation';
const ESCALATION_PROXY_URL = '/crm-api/mobileapi/Client/esclation';

const SAVE_ESCALATION_REPLY_DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/Client/save_escalation_reply';
const SAVE_ESCALATION_REPLY_PROXY_URL = '/crm-api/mobileapi/Client/save_escalation_reply';

export interface ApiEscalationResponse {
  status: boolean;
  message?: string;
  data?: any;
  page?: number;
  total?: number;
  total_pages?: number;
}

const CREATE_ESCALATION_DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/Client/create_escalation';
const CREATE_ESCALATION_PROXY_URL = '/crm-api/mobileapi/Client/create_escalation';

export async function createEscalation(
  token: string,
  clientId: number | string,
  remark: string,
  assignedTo: number = 5
): Promise<{ success: boolean; message: string; data?: EscalationItem }> {
  const headers: Record<string, string> = {
    'Content-Type': 'application/json',
  };

  if (token) {
    headers['Authorization'] = token.startsWith('Bearer ') ? token : `Bearer ${token}`;
    headers['token'] = token;
    headers['X-Api-Token'] = token;
  }

  const clientIdNum = typeof clientId === 'number' ? clientId : parseInt(String(clientId).replace(/\D/g, ''), 10) || 513;

  const payload = JSON.stringify({
    token,
    client_id: clientIdNum,
    assigned_to: assignedTo,
    remark,
  });

  let rawResponse: any = null;

  try {
    const res = await fetch(CREATE_ESCALATION_PROXY_URL, { method: 'POST', headers, body: payload });
    rawResponse = await safeParseJson<any>(res);
  } catch (e) {
    console.warn('Proxy POST create_escalation failed:', e);
  }

  if (!rawResponse || typeof rawResponse.status === 'undefined') {
    try {
      const res = await fetch(CREATE_ESCALATION_DIRECT_URL, { method: 'POST', headers, body: payload });
      rawResponse = await safeParseJson<any>(res);
    } catch (e) {
      console.warn('Direct POST create_escalation failed:', e);
    }
  }

  if (!rawResponse || !rawResponse.status) {
    return {
      success: false,
      message: rawResponse?.message || 'Failed to create escalation.',
    };
  }

  const newEscalation = rawResponse.data ? mapApiItemToEscalation(rawResponse.data) : undefined;

  return {
    success: true,
    message: rawResponse.message || 'Escalation created successfully',
    data: newEscalation,
  };
}

export async function fetchEscalationList(
  token: string,
  clientId?: string | number,
  page = 1,
  limit = 50,
  status?: string
): Promise<EscalationItem[]> {
  const payloadObj: Record<string, any> = {
    page,
    limit,
  };

  if (clientId !== undefined && clientId !== null && clientId !== '') {
    const numId = typeof clientId === 'number' ? clientId : parseInt(String(clientId).replace(/\D/g, ''), 10);
    if (!isNaN(numId) && numId > 0) {
      payloadObj.client_id = numId;
    }
  }

  if (status && status.trim()) {
    payloadObj.status = status.trim();
  }

  const rawResponse = await fetchCrmEndpoint<ApiEscalationResponse>(
    ESCALATION_DIRECT_URL,
    ESCALATION_PROXY_URL,
    token,
    payloadObj
  );

  if (!rawResponse || !rawResponse.status) {
    console.warn('Escalation API response status false/empty:', rawResponse?.message);
    return [];
  }

  let list: any[] = [];
  if (Array.isArray(rawResponse.data)) {
    list = rawResponse.data;
  } else if (rawResponse.data && Array.isArray(rawResponse.data.data)) {
    list = rawResponse.data.data;
  }

  return list.map(mapApiItemToEscalation);
}

export async function saveEscalationReply(
  token: string,
  escalationId: number | string,
  comment: string
): Promise<{ success: boolean; message: string; newComment?: EscalationComment; newStatus?: string }> {
  const headers: Record<string, string> = {
    'Content-Type': 'application/json',
  };

  if (token) {
    headers['Authorization'] = token.startsWith('Bearer ') ? token : `Bearer ${token}`;
    headers['token'] = token;
    headers['X-Api-Token'] = token;
  }

  const payload = JSON.stringify({
    token,
    escalation_id: Number(escalationId) || escalationId,
    comment,
  });

  let rawResponse: any = null;

  try {
    const res = await fetch(SAVE_ESCALATION_REPLY_PROXY_URL, { method: 'POST', headers, body: payload });
    rawResponse = await safeParseJson<any>(res);
  } catch (e) {
    console.warn('Proxy POST save_escalation_reply failed:', e);
  }

  if (!rawResponse || typeof rawResponse.status === 'undefined') {
    try {
      const res = await fetch(SAVE_ESCALATION_REPLY_DIRECT_URL, { method: 'POST', headers, body: payload });
      rawResponse = await safeParseJson<any>(res);
    } catch (e) {
      console.warn('Direct POST save_escalation_reply failed:', e);
    }
  }

  if (!rawResponse || !rawResponse.status) {
    return {
      success: false,
      message: rawResponse?.message || 'Failed to save escalation comment.',
    };
  }

  const data = rawResponse.data || {};
  const newComment: EscalationComment = {
    id: data.id || Date.now(),
    escalation_id: data.escalation_id || escalationId,
    user_id: data.user_id || '',
    user_name: data.user_name || 'You',
    comment: data.comment || comment,
    created_at: data.created_at || new Date().toISOString(),
  };

  return {
    success: true,
    message: rawResponse.message || 'Escalation reply saved successfully',
    newComment,
    newStatus: data.escalation_status,
  };
}

export function mapApiItemToFinalValidation(raw: any): FinalValidationItem {
  const id = raw.design_id || raw.id || Math.random().toString();
  const clientName = raw.client_name || raw.clientName || 'N/A';
  const clientId =
    raw.client_sr_id && raw.client_sr_id !== '-'
      ? raw.client_sr_id
      : raw.client_id
        ? `HC${raw.client_id}`
        : raw.clientId || 'N/A';

  const designType = raw.design_type || raw.designType || raw.design_style || 'Modular Design';
  const designStyle = raw.design_style || raw.designStyle || 'Post Validation Design';
  const isFinalBadge =
    raw.is_final === 1 || raw.is_final === '1' || raw.isFinal === 'Yes' || raw.isFinal === '1' ? 'Yes' : 'No';

  const uploadFiles: string[] = Array.isArray(raw.upload_file)
    ? raw.upload_file
    : typeof raw.upload_file === 'string' && raw.upload_file
      ? [raw.upload_file]
      : [];

  const mainPdfUrl = uploadFiles[0] || '';
  const driveUrl = raw.upload_url || '';

  const fileName = mainPdfUrl
    ? mainPdfUrl.split('/').pop() || `${clientName}_Final_Validation.pdf`
    : `${clientName}_Final_Validation.pdf`;

  const fileUrl = mainPdfUrl
    ? mainPdfUrl.split('/').pop() || 'FILE_PDF'
    : 'FILE_PDF';

  const primaryUrl = driveUrl || mainPdfUrl || '#';

  return {
    id,
    design_id: raw.design_id,
    clientName,
    clientId,
    client_id: raw.client_id,
    client_sr_id: raw.client_sr_id,
    client_name: raw.client_name,
    fileName,
    fileUrl,
    isFinal: isFinalBadge,
    is_final: raw.is_final,
    designType,
    design_type: raw.design_type,
    designStyle,
    design_style: raw.design_style,
    url: primaryUrl,
    status: raw.status || 'Approved',
    uploadedBy: raw.uploaded_by_name || raw.uploadedBy || 'N/A',
    uploaded_by_name: raw.uploaded_by_name,
    date: raw.created_at || raw.date || '',
    created_at: raw.created_at,
    remark: raw.remark || '',
    upload_file: uploadFiles,
    upload_url: driveUrl,
  };
}

const FINAL_VALIDATION_DESIGN_DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/Client/final_validation_design';
const FINAL_VALIDATION_DESIGN_PROXY_URL = '/crm-api/mobileapi/Client/final_validation_design';

export interface ApiFinalValidationResponse {
  status: boolean;
  message?: string;
  data?: any;
  page?: number;
  total?: number;
  total_pages?: number;
}

export async function fetchFinalValidationDesignList(
  token: string,
  clientId?: string | number,
  designStyle = 'Post Validation Design',
  status = '',
  page = 1,
  limit = 50
): Promise<FinalValidationItem[]> {
  const payloadObj: Record<string, any> = {
    page,
    limit,
    client_id: clientId || '',
    design_style: designStyle || '',
    status: status || '',
  };

  const rawResponse = await fetchCrmEndpoint<ApiFinalValidationResponse>(
    FINAL_VALIDATION_DESIGN_DIRECT_URL,
    FINAL_VALIDATION_DESIGN_PROXY_URL,
    token,
    payloadObj
  );

  if (!rawResponse || !rawResponse.status) {
    console.warn('Final validation design API response status false/empty:', rawResponse?.message);
    return [];
  }

  let list: any[] = [];
  if (Array.isArray(rawResponse.data)) {
    list = rawResponse.data;
  } else if (rawResponse.data && Array.isArray(rawResponse.data.data)) {
    list = rawResponse.data.data;
  } else if (rawResponse.data && typeof rawResponse.data === 'object') {
    const possibleArray = Object.values(rawResponse.data).find((v) => Array.isArray(v));
    if (possibleArray && Array.isArray(possibleArray)) {
      list = possibleArray;
    }
  }

  return list.map(mapApiItemToFinalValidation);
}

export function mapApiItemToOnSitePurchase(raw: any): OnSitePurchaseItem {
  const id = raw.id || Math.random().toString();
  const clientName = raw.client_name || raw.clientName || 'N/A';
  const clientId =
    raw.client_sr_id && raw.client_sr_id !== '-'
      ? raw.client_sr_id
      : raw.client_id
        ? `HC${raw.client_id}`
        : raw.clientId || 'N/A';

  const rawUploadFiles: any[] = Array.isArray(raw.upload_file)
    ? raw.upload_file
    : typeof raw.upload_file === 'string' && raw.upload_file
      ? [raw.upload_file]
      : [];

  const cleanFileUrls: string[] = [];
  for (const item of rawUploadFiles) {
    let u = '';
    if (typeof item === 'object' && item) {
      u = item.file_url || item.path || item.url || '';
    } else if (typeof item === 'string') {
      u = item;
    }
    if (u && u !== '#') {
      if (!u.startsWith('http://') && !u.startsWith('https://')) {
        u = `https://crm.hcinterior.in/${u.replace(/^\//, '')}`;
      }
      cleanFileUrls.push(u);
    }
  }

  let fileUrl = cleanFileUrls[0] || '';
  if (!fileUrl) {
    let rawUrl = raw.upload_url || raw.fileUrl || '';
    if (rawUrl && rawUrl !== '#') {
      if (!rawUrl.startsWith('http://') && !rawUrl.startsWith('https://')) {
        fileUrl = `https://crm.hcinterior.in/${rawUrl.replace(/^\//, '')}`;
      } else {
        fileUrl = rawUrl;
      }
    } else {
      fileUrl = '#';
    }
  }

  const firstFileObj = rawUploadFiles[0];
  const fileName =
    raw.file_name ||
    raw.fileName ||
    (typeof firstFileObj === 'object' && firstFileObj?.fileName ? firstFileObj.fileName : `${clientName}_OnSitePurchase`);

  return {
    id,
    clientName,
    clientId,
    client_id: raw.client_id,
    client_sr_id: raw.client_sr_id,
    client_name: raw.client_name,
    fileName,
    fileUrl,
    status: raw.status || 'Pending',
    date: raw.created_date || raw.date || raw.created_at || '',
    created_date: raw.created_date,
    updated_date: raw.updated_date,
    status_approve_date: raw.status_approve_date,
    status_approve_by: raw.status_approve_by,
    remark: raw.remark || '',
    uploaded_by: raw.uploaded_by,
    upload_file: cleanFileUrls,
    upload_url: fileUrl,
    brand: raw.brand || '',
    message: raw.site_message || raw.message || '',
    site_message: raw.site_message || raw.message || '',
  };
}

const ON_SITE_PURCHASE_DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/Client/on_site_purchase_list';
const ON_SITE_PURCHASE_PROXY_URL = '/crm-api/mobileapi/Client/on_site_purchase_list';

const CREATE_ON_SITE_PURCHASE_DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/Client/new_on_site_purchase';
const CREATE_ON_SITE_PURCHASE_PROXY_URL = '/crm-api/mobileapi/Client/new_on_site_purchase';

export interface ApiOnSitePurchaseResponse {
  status: boolean;
  message?: string;
  data?: any;
  page?: number;
  total?: number;
  total_pages?: number;
}

export async function createOnSitePurchase(
  token: string,
  clientId: number | string,
  fileName: string,
  file?: File | Blob | null,
  brand?: string,
  message?: string
): Promise<{ success: boolean; message: string; data?: OnSitePurchaseItem }> {
  const { token: effectiveToken } = getEffectiveTokenAndUserId(token);

  const rawIdStr = String(clientId || '').trim();
  const cleanNumericId = rawIdStr.replace(/\D/g, '');
  const finalClientId = cleanNumericId || rawIdStr;

  const formData = new FormData();
  formData.append('token', effectiveToken);
  formData.append('client_id', finalClientId);
  formData.append('file_name', fileName);
  if (brand !== undefined && brand !== null && brand.trim() !== '') {
    formData.append('brand', brand.trim());
  }
  if (message !== undefined && message !== null && message.trim() !== '') {
    formData.append('message', message.trim());
  }
  if (file) {
    formData.append('files', file);
  }

  const baseHeaders: Record<string, string> = {
    'Accept': 'application/json',
  };

  if (effectiveToken) {
    baseHeaders['Authorization'] = effectiveToken.startsWith('Bearer ') ? effectiveToken : `Bearer ${effectiveToken}`;
    baseHeaders['token'] = effectiveToken;
    baseHeaders['X-Api-Token'] = effectiveToken;
  }

  const isApk = isMobileApkEnvironment();
  const urls = isApk
    ? [CREATE_ON_SITE_PURCHASE_DIRECT_URL, CREATE_ON_SITE_PURCHASE_PROXY_URL]
    : [CREATE_ON_SITE_PURCHASE_PROXY_URL, CREATE_ON_SITE_PURCHASE_DIRECT_URL];

  let rawResponse: any = null;

  for (const url of urls) {
    try {
      const res = await fetch(url, {
        method: 'POST',
        headers: baseHeaders,
        body: formData,
      });
      rawResponse = await safeParseJson<any>(res);
      if (rawResponse && typeof rawResponse.status !== 'undefined') {
        break;
      }
    } catch (e) {
      console.warn(`Fetch createOnSitePurchase from ${url} failed:`, e);
    }
  }

  if (!rawResponse || !rawResponse.status) {
    return {
      success: false,
      message: rawResponse?.message || 'Failed to create On-Site Purchase request.',
    };
  }

  const newPurchaseItem = rawResponse.data ? mapApiItemToOnSitePurchase(rawResponse.data) : undefined;

  return {
    success: true,
    message: rawResponse.message || 'On site purchase request created successfully',
    data: newPurchaseItem,
  };
}

export async function fetchOnSitePurchaseList(
  token: string,
  clientId?: string | number,
  status = '',
  startDate = '',
  endDate = '',
  page = 1,
  limit = 50
): Promise<OnSitePurchaseItem[]> {
  const payloadObj: Record<string, any> = {
    page,
    limit,
  };

  if (clientId !== undefined && clientId !== null && clientId !== '') {
    const numId = typeof clientId === 'number' ? clientId : parseInt(String(clientId).replace(/\D/g, ''), 10);
    if (!isNaN(numId) && numId > 0) {
      payloadObj.client_id = numId;
    }
  }

  if (status && status !== 'All') {
    payloadObj.status = status;
  }
  if (startDate) payloadObj.start_date = startDate;
  if (endDate) payloadObj.end_date = endDate;

  const rawResponse = await fetchCrmEndpoint<ApiOnSitePurchaseResponse>(
    ON_SITE_PURCHASE_DIRECT_URL,
    ON_SITE_PURCHASE_PROXY_URL,
    token,
    payloadObj
  );

  if (!rawResponse || !rawResponse.status) {
    console.warn('On Site Purchase API response status false/empty:', rawResponse?.message);
    return [];
  }

  let list: any[] = [];
  if (Array.isArray(rawResponse.data)) {
    list = rawResponse.data;
  } else if (rawResponse.data && Array.isArray(rawResponse.data.data)) {
    list = rawResponse.data.data;
  } else if (rawResponse.data && typeof rawResponse.data === 'object') {
    const possibleArray = Object.values(rawResponse.data).find((v) => Array.isArray(v));
    if (possibleArray && Array.isArray(possibleArray)) {
      list = possibleArray;
    }
  }

  return list.map(mapApiItemToOnSitePurchase);
}

// ============================================================================
// ON SITE PURCHASE REQUEST (NEW) - WITH LINE ITEMS APIS
// ============================================================================

const OSP_LIST_NEW_DIRECT = 'https://crm.hcinterior.in/mobileapi/client/on_site_purchase_list_new';
const OSP_LIST_NEW_PROXY = '/crm-api/mobileapi/client/on_site_purchase_list_new';

const OSP_CREATE_NEW_DIRECT = 'https://crm.hcinterior.in/mobileapi/client/create_on_site_purchase_request_new';
const OSP_CREATE_NEW_PROXY = '/crm-api/mobileapi/client/create_on_site_purchase_request_new';

const OSP_ACCEPT_REJECT_DIRECT = 'https://crm.hcinterior.in/mobileapi/client/accept_reject_purchase_request_new';
const OSP_ACCEPT_REJECT_PROXY = '/crm-api/mobileapi/client/accept_reject_purchase_request_new';

const OSP_UPDATE_PARENT_STATUS_DIRECT = 'https://crm.hcinterior.in/mobileapi/client/update_parent_request_status_new';
const OSP_UPDATE_PARENT_STATUS_PROXY = '/crm-api/mobileapi/client/update_parent_request_status_new';

const OSP_UPDATE_DELIVERY_STATUS_DIRECT = 'https://crm.hcinterior.in/mobileapi/client/update_on_site_purchase_delivery_status_new';
const OSP_UPDATE_DELIVERY_STATUS_PROXY = '/crm-api/mobileapi/client/update_on_site_purchase_delivery_status_new';
const OSP_UPDATE_DELIVERY_STATUS_ALIAS_DIRECT = 'https://crm.hcinterior.in/mobileapi/client/on_site_purchase_delivery_status_update_new';
const OSP_UPDATE_DELIVERY_STATUS_ALIAS_PROXY = '/crm-api/mobileapi/client/on_site_purchase_delivery_status_update_new';

const OSP_ITEM_ORDER_TOGGLE_DIRECT = 'https://crm.hcinterior.in/mobileapi/client/on_site_purchase_item_order_toggle_new';
const OSP_ITEM_ORDER_TOGGLE_PROXY = '/crm-api/mobileapi/client/on_site_purchase_item_order_toggle_new';

const OSP_ITEM_STATUS_UPDATE_DIRECT = 'https://crm.hcinterior.in/mobileapi/client/on_site_purchase_item_status_update_new';
const OSP_ITEM_STATUS_UPDATE_PROXY = '/crm-api/mobileapi/client/on_site_purchase_item_status_update_new';

const OSP_UPLOAD_PHOTOS_DIRECT = 'https://crm.hcinterior.in/mobileapi/client/upload_on_site_purchase_photos_new';
const OSP_UPLOAD_PHOTOS_PROXY = '/crm-api/mobileapi/client/upload_on_site_purchase_photos_new';

const OSP_DELETE_PHOTO_DIRECT = 'https://crm.hcinterior.in/mobileapi/client/delete_on_site_purchase_photo_new';
const OSP_DELETE_PHOTO_PROXY = '/crm-api/mobileapi/client/delete_on_site_purchase_photo_new';

const OSP_DELETE_REQUEST_DIRECT = 'https://crm.hcinterior.in/mobileapi/client/delete_on_site_purchase_request_new';
const OSP_DELETE_REQUEST_PROXY = '/crm-api/mobileapi/client/delete_on_site_purchase_request_new';

const OSP_CATEGORY_LIST_DIRECT = 'https://crm.hcinterior.in/mobileapi/client/get_purchase_item_category_list';
const OSP_CATEGORY_LIST_PROXY = '/crm-api/mobileapi/client/get_purchase_item_category_list';

const OSP_BRAND_LIST_DIRECT = 'https://crm.hcinterior.in/mobileapi/client/get_purchase_item_brand_list';
const OSP_BRAND_LIST_PROXY = '/crm-api/mobileapi/client/get_purchase_item_brand_list';

export interface ApiOnSitePurchaseListNewResponse {
  status: boolean;
  message?: string;
  total_records?: number;
  page?: number;
  limit?: number;
  data?: any[];
}

export function mapApiItemToOnSitePurchaseRequest(raw: any): OnSitePurchaseRequestItem {
  const id = Number(raw.id || raw.purchase_id || 0);
  const client_id = Number(raw.client_id || 0);
  const client_name = raw.client_name || raw.clientName || '';
  const client_sr_id = raw.client_sr_id || (client_id ? `HC${client_id}` : '');
  const purchase_no = raw.purchase_no || raw.purchaseNo || `OSPR-${String(id).padStart(4, '0')}`;
  const request_status = raw.request_status || raw.status || 'Pending';
  const delivery_status = raw.delivery_status || raw.deliveryStatus || '';
  const status = raw.status || request_status;
  const remark = raw.remark || '';
  const uploaded_by = raw.uploaded_by || '';
  const creator_name = raw.creator_name || raw.requested_by || 'Staff';
  const created_date = raw.created_date || raw.created_at || raw.date || '';

  // Process items
  const rawItems = Array.isArray(raw.items) ? raw.items : [];
  const items: OnSitePurchaseLineItem[] = rawItems.map((it: any, index: number) => ({
    id: Number(it.id || index + 1),
    purchase_id: Number(it.purchase_id || id),
    item_category: it.item_category || it.category || 'General',
    item: it.item || it.item_name || it.description || '',
    qty: it.qty || it.quantity || 1,
    unit: it.unit || 'Nos',
    brand: it.brand || '',
    remarks: it.remarks || it.remark || '',
    status: it.status || 'Pending',
    is_ordered: typeof it.is_ordered !== 'undefined' ? Number(it.is_ordered) : (it.status === 'Ordered' || it.status === 'Send' || it.status === 'Recieved' ? 1 : 0),
    approver_name: it.approver_name || '',
    status_approve_date: it.status_approve_date || it.approve_date || '',
    approve_date: it.approve_date || it.status_approve_date || '',
    approval_remarks: it.approval_remarks || '',
  }));

  // Process photos
  const rawPhotos = Array.isArray(raw.photos) ? raw.photos : [];
  const photos: OnSitePurchasePhoto[] = rawPhotos.map((p: any) => {
    let url = p.file_url || p.url || p.path || '';
    if (url && !url.startsWith('http://') && !url.startsWith('https://')) {
      url = `https://crm.hcinterior.in/${url.replace(/^\//, '')}`;
    }
    return {
      fileName: p.fileName || p.file_name || p.name || 'photo.jpg',
      path: p.path || '',
      is_image: typeof p.is_image !== 'undefined' ? Boolean(p.is_image) : true,
      file_url: url,
    };
  });

  let pdf_url = raw.pdf_url || '';
  if (!pdf_url && id) {
    pdf_url = `https://crm.hcinterior.in/admin/client/on_site_purchase_pdf/${id}/0`;
  }
  let pdf_download = raw.pdf_download || '';
  if (!pdf_download && id) {
    pdf_download = `https://crm.hcinterior.in/admin/client/on_site_purchase_pdf/${id}/1`;
  }

  return {
    id,
    client_id,
    client_name,
    client_sr_id,
    purchase_no,
    request_status,
    delivery_status,
    status,
    remark,
    uploaded_by,
    creator_name,
    created_date,
    items_count: items.length || Number(raw.items_count || 0),
    items,
    photos_count: photos.length || Number(raw.photos_count || 0),
    photos,
    pdf_url,
    pdf_download,
  };
}

// 1. GET ON SITE PURCHASE REQUESTS LIST
export async function fetchOnSitePurchaseListNew(
  token: string,
  clientId?: number | string,
  requestStatus = '',
  page = 1,
  limit = 50
): Promise<{ list: OnSitePurchaseRequestItem[]; total: number; message?: string }> {
  const payload: Record<string, any> = {
    page,
    limit,
  };

  if (clientId !== undefined && clientId !== null && clientId !== '') {
    const numId = typeof clientId === 'number' ? clientId : parseInt(String(clientId).replace(/\D/g, ''), 10);
    if (!isNaN(numId) && numId > 0) {
      payload.client_id = numId;
    }
  }

  if (requestStatus && requestStatus !== 'All') {
    payload.request_status = requestStatus;
  }

  const rawResponse = await fetchCrmEndpoint<ApiOnSitePurchaseListNewResponse>(
    OSP_LIST_NEW_DIRECT,
    OSP_LIST_NEW_PROXY,
    token,
    payload
  );

  if (!rawResponse || !rawResponse.status) {
    console.warn('On Site Purchase List (New) API failed/empty:', rawResponse?.message);
    return { list: [], total: 0, message: rawResponse?.message };
  }

  let rawList: any[] = [];
  if (Array.isArray(rawResponse.data)) {
    rawList = rawResponse.data;
  } else if (rawResponse.data && Array.isArray((rawResponse.data as any).data)) {
    rawList = (rawResponse.data as any).data;
  }

  const list = rawList.map(mapApiItemToOnSitePurchaseRequest);
  const total = rawResponse.total_records || list.length;

  return { list, total, message: rawResponse.message };
}

// 2. CREATE NEW ON SITE PURCHASE REQUEST
export async function createOnSitePurchaseRequestNew(
  token: string,
  clientId: number | string,
  items: Array<{
    item_category: string;
    item: string;
    qty: string | number;
    unit: string;
    brand?: string;
    remarks?: string;
  }>
): Promise<{ success: boolean; message: string; purchase_id?: number; purchase_no?: string; data?: any }> {
  const { token: effectiveToken, userId } = getEffectiveTokenAndUserId(token);
  const numId = typeof clientId === 'number' ? clientId : parseInt(String(clientId).replace(/\D/g, ''), 10);

  const payload = {
    token: effectiveToken,
    user_id: userId,
    client_id: numId,
    items,
  };

  const isApk = isMobileApkEnvironment();
  const urls = isApk ? [OSP_CREATE_NEW_DIRECT, OSP_CREATE_NEW_PROXY] : [OSP_CREATE_NEW_PROXY, OSP_CREATE_NEW_DIRECT];

  const baseHeaders: Record<string, string> = {
    'Accept': 'application/json',
    'Content-Type': 'application/json',
  };

  if (effectiveToken) {
    baseHeaders['Authorization'] = effectiveToken.startsWith('Bearer ') ? effectiveToken : `Bearer ${effectiveToken}`;
    baseHeaders['token'] = effectiveToken;
    baseHeaders['X-Api-Token'] = effectiveToken;
  }

  for (const url of urls) {
    try {
      const res = await fetch(url, {
        method: 'POST',
        headers: baseHeaders,
        body: JSON.stringify(payload),
      });
      const data = await safeParseJson<any>(res);
      if (data && typeof data.status !== 'undefined') {
        if (data.status) {
          return {
            success: true,
            message: data.message || 'On site purchase request created successfully',
            purchase_id: data.purchase_id,
            purchase_no: data.purchase_no,
            data: data.data || data,
          };
        } else {
          return {
            success: false,
            message: data.message || 'Failed to create on site purchase request',
          };
        }
      }
    } catch (e: any) {
      console.warn(`Create on site purchase request failed via ${url}:`, e);
    }
  }

  // Fallback to form-data format if json endpoint returns error or fails
  try {
    const formData = new FormData();
    formData.append('token', effectiveToken);
    formData.append('user_id', userId);
    formData.append('client_id', String(numId));
    items.forEach((it) => {
      formData.append('item_category[]', it.item_category);
      formData.append('item[]', it.item);
      formData.append('qty[]', String(it.qty));
      formData.append('unit[]', it.unit || 'Nos');
      formData.append('brand[]', it.brand || '');
      formData.append('remarks[]', it.remarks || '');
    });

    for (const url of urls) {
      const res = await fetch(url, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          ...(effectiveToken ? { 'Authorization': `Bearer ${effectiveToken}`, 'token': effectiveToken } : {}),
        },
        body: formData,
      });
      const data = await safeParseJson<any>(res);
      if (data && data.status) {
        return {
          success: true,
          message: data.message || 'On site purchase request created successfully',
          purchase_id: data.purchase_id,
          purchase_no: data.purchase_no,
          data: data.data || data,
        };
      }
    }
  } catch (err: any) {
    console.warn('FormData fallback failed:', err);
  }

  return { success: false, message: 'Server connection error while creating purchase request' };
}

// 3. ACCEPT OR REJECT PURCHASE REQUEST (PARENT LEVEL)
export async function acceptRejectPurchaseRequestNew(
  token: string,
  purchaseId: number,
  action: 'accept' | 'reject',
  remark = ''
): Promise<{ success: boolean; message: string; request_status?: string; data?: any }> {
  const payload: Record<string, any> = {
    purchase_id: purchaseId,
    action,
    remark,
  };

  const rawResponse = await fetchCrmEndpoint<any>(
    OSP_ACCEPT_REJECT_DIRECT,
    OSP_ACCEPT_REJECT_PROXY,
    token,
    payload
  );

  if (rawResponse && rawResponse.status) {
    return {
      success: true,
      message: rawResponse.message || `Purchase request ${action}ed successfully`,
      request_status: rawResponse.request_status,
      data: rawResponse,
    };
  }

  return {
    success: false,
    message: rawResponse?.message || `Failed to ${action} purchase request`,
  };
}

// 4. UPDATE PARENT REQUEST STATUS
export async function updateParentRequestStatusNew(
  token: string,
  purchaseId: number,
  requestStatus: 'Accepted' | 'Completed' | 'Partial' | string
): Promise<{ success: boolean; message: string; request_status?: string; data?: any }> {
  const payload: Record<string, any> = {
    purchase_id: purchaseId,
    request_status: requestStatus,
  };

  const rawResponse = await fetchCrmEndpoint<any>(
    OSP_UPDATE_PARENT_STATUS_DIRECT,
    OSP_UPDATE_PARENT_STATUS_PROXY,
    token,
    payload
  );

  if (rawResponse && rawResponse.status) {
    return {
      success: true,
      message: rawResponse.message || `Request status updated to ${requestStatus}`,
      request_status: rawResponse.request_status || requestStatus,
      data: rawResponse,
    };
  }

  return {
    success: false,
    message: rawResponse?.message || 'Failed to update request status',
  };
}

// 4b. UPDATE ON SITE PURCHASE DELIVERY STATUS
export async function updateOnSitePurchaseDeliveryStatusNew(
  token: string,
  purchaseId: number,
  deliveryStatus: 'Partial' | 'Completed' | string
): Promise<{
  success: boolean;
  message: string;
  delivery_status?: string;
  request_status?: string;
  approver_name?: string;
  approve_date?: string;
  items?: any[];
  data?: any;
}> {
  const payload: Record<string, any> = {
    purchase_id: purchaseId,
    delivery_status: deliveryStatus,
  };

  const rawResponse = await fetchCrmEndpoint<any>(
    OSP_UPDATE_DELIVERY_STATUS_DIRECT,
    OSP_UPDATE_DELIVERY_STATUS_PROXY,
    token,
    payload
  );

  if (rawResponse && rawResponse.status) {
    return {
      success: true,
      message: rawResponse.message || `Delivery status updated to ${deliveryStatus}`,
      delivery_status: rawResponse.delivery_status || deliveryStatus,
      request_status: rawResponse.request_status,
      approver_name: rawResponse.approver_name,
      approve_date: rawResponse.approve_date,
      items: rawResponse.items,
      data: rawResponse,
    };
  }

  // Fallback to alias endpoint if primary fails
  try {
    const aliasResponse = await fetchCrmEndpoint<any>(
      OSP_UPDATE_DELIVERY_STATUS_ALIAS_DIRECT,
      OSP_UPDATE_DELIVERY_STATUS_ALIAS_PROXY,
      token,
      payload
    );
    if (aliasResponse && aliasResponse.status) {
      return {
        success: true,
        message: aliasResponse.message || `Delivery status updated to ${deliveryStatus}`,
        delivery_status: aliasResponse.delivery_status || deliveryStatus,
        request_status: aliasResponse.request_status,
        approver_name: aliasResponse.approver_name,
        approve_date: aliasResponse.approve_date,
        items: aliasResponse.items,
        data: aliasResponse,
      };
    }
  } catch (err) {
    console.warn('Fallback alias for update delivery status failed:', err);
  }

  return {
    success: false,
    message: rawResponse?.message || 'Failed to update delivery status',
  };
}

// 5. TOGGLE ITEM MATERIAL ORDER STATUS (LINE ITEM LEVEL)
export async function toggleItemMaterialOrderNew(
  token: string,
  itemId: number,
  isOrdered: 1 | 0
): Promise<{ success: boolean; message: string; item_status?: string; data?: any }> {
  const payload: Record<string, any> = {
    item_id: itemId,
    is_ordered: isOrdered,
  };

  const rawResponse = await fetchCrmEndpoint<any>(
    OSP_ITEM_ORDER_TOGGLE_DIRECT,
    OSP_ITEM_ORDER_TOGGLE_PROXY,
    token,
    payload
  );

  if (rawResponse && rawResponse.status) {
    return {
      success: true,
      message: rawResponse.message || `Item status updated`,
      item_status: rawResponse.item_status || (isOrdered === 1 ? 'Ordered' : 'Pending'),
      data: rawResponse,
    };
  }

  return {
    success: false,
    message: rawResponse?.message || 'Failed to update item order status',
  };
}

// 6. UPDATE ITEM RECEIVING / REJECTION STATUS (LINE ITEM LEVEL)
export async function updateItemStatusNew(
  token: string,
  requestId: number,
  status: 'Recieved' | 'Reject',
  approvalRemarks = ''
): Promise<{ success: boolean; message: string; item_status?: string; approver_name?: string; approve_date?: string; data?: any }> {
  const payload: Record<string, any> = {
    request_id: requestId,
    status,
    approval_remarks: approvalRemarks,
  };

  const rawResponse = await fetchCrmEndpoint<any>(
    OSP_ITEM_STATUS_UPDATE_DIRECT,
    OSP_ITEM_STATUS_UPDATE_PROXY,
    token,
    payload
  );

  if (rawResponse && rawResponse.status) {
    return {
      success: true,
      message: rawResponse.message || `Item status updated to ${status}`,
      item_status: rawResponse.item_status || status,
      approver_name: rawResponse.approver_name,
      approve_date: rawResponse.approve_date,
      data: rawResponse,
    };
  }

  return {
    success: false,
    message: rawResponse?.message || `Failed to update item status to ${status}`,
  };
}

// 7. UPLOAD SITE PHOTOS FOR PURCHASE REQUEST
export async function uploadOnSitePurchasePhotosNew(
  token: string,
  purchaseId: number,
  files: File[] | FileList
): Promise<{ success: boolean; message: string; photos?: OnSitePurchasePhoto[]; uploaded_count?: number }> {
  const { token: effectiveToken, userId } = getEffectiveTokenAndUserId(token);
  const formData = new FormData();
  formData.append('token', effectiveToken);
  formData.append('user_id', userId);
  formData.append('purchase_id', String(purchaseId));

  const fileArray = Array.from(files);
  fileArray.forEach((f) => {
    formData.append('photos[]', f);
    formData.append('files[]', f);
  });

  const baseHeaders: Record<string, string> = {
    'Accept': 'application/json',
  };
  if (effectiveToken) {
    baseHeaders['Authorization'] = effectiveToken.startsWith('Bearer ') ? effectiveToken : `Bearer ${effectiveToken}`;
    baseHeaders['token'] = effectiveToken;
  }

  const isApk = isMobileApkEnvironment();
  const urls = isApk ? [OSP_UPLOAD_PHOTOS_DIRECT, OSP_UPLOAD_PHOTOS_PROXY] : [OSP_UPLOAD_PHOTOS_PROXY, OSP_UPLOAD_PHOTOS_DIRECT];

  for (const url of urls) {
    try {
      const res = await fetch(url, {
        method: 'POST',
        headers: baseHeaders,
        body: formData,
      });
      const data = await safeParseJson<any>(res);
      if (data && data.status) {
        const rawPhotos = Array.isArray(data.photos) ? data.photos : [];
        const photos: OnSitePurchasePhoto[] = rawPhotos.map((p: any) => {
          let u = p.file_url || p.url || p.path || '';
          if (u && !u.startsWith('http://') && !u.startsWith('https://')) {
            u = `https://crm.hcinterior.in/${u.replace(/^\//, '')}`;
          }
          return {
            fileName: p.fileName || p.file_name || 'photo.jpg',
            path: p.path || '',
            is_image: true,
            file_url: u,
          };
        });
        return {
          success: true,
          message: data.message || `${fileArray.length} photos uploaded successfully`,
          photos,
          uploaded_count: data.uploaded_count || fileArray.length,
        };
      }
    } catch (e: any) {
      console.warn(`Upload photos failed via ${url}:`, e);
    }
  }

  return { success: false, message: 'Failed to upload photos' };
}

// 8. DELETE SITE PHOTO
export async function deleteOnSitePurchasePhotoNew(
  token: string,
  purchaseId: number,
  fileName: string
): Promise<{ success: boolean; message: string; photos?: OnSitePurchasePhoto[] }> {
  const payload: Record<string, any> = {
    purchase_id: purchaseId,
    file_name: fileName,
  };

  const rawResponse = await fetchCrmEndpoint<any>(
    OSP_DELETE_PHOTO_DIRECT,
    OSP_DELETE_PHOTO_PROXY,
    token,
    payload
  );

  if (rawResponse && rawResponse.status) {
    const rawPhotos = Array.isArray(rawResponse.photos) ? rawResponse.photos : [];
    const photos: OnSitePurchasePhoto[] = rawPhotos.map((p: any) => {
      let u = p.file_url || p.url || p.path || '';
      if (u && !u.startsWith('http://') && !u.startsWith('https://')) {
        u = `https://crm.hcinterior.in/${u.replace(/^\//, '')}`;
      }
      return {
        fileName: p.fileName || p.file_name || '',
        path: p.path || '',
        is_image: true,
        file_url: u,
      };
    });
    return {
      success: true,
      message: rawResponse.message || 'Photo deleted successfully',
      photos,
    };
  }

  return {
    success: false,
    message: rawResponse?.message || 'Failed to delete photo',
  };
}

// 9. DELETE ON SITE PURCHASE REQUEST
export async function deleteOnSitePurchaseRequestNew(
  token: string,
  purchaseId: number
): Promise<{ success: boolean; message: string }> {
  const payload: Record<string, any> = {
    purchase_id: purchaseId,
  };

  const rawResponse = await fetchCrmEndpoint<any>(
    OSP_DELETE_REQUEST_DIRECT,
    OSP_DELETE_REQUEST_PROXY,
    token,
    payload
  );

  if (rawResponse && rawResponse.status) {
    return {
      success: true,
      message: rawResponse.message || 'Purchase request deleted successfully',
    };
  }

  return {
    success: false,
    message: rawResponse?.message || 'Failed to delete purchase request',
  };
}

// 10. GET PURCHASE ITEM CATEGORIES LIST
export async function fetchPurchaseItemCategories(
  token?: string
): Promise<{ success: boolean; data: PurchaseItemCategory[]; message: string }> {
  const { token: effectiveToken } = getEffectiveTokenAndUserId(token);
  const rawResponse = await fetchCrmEndpoint<PurchaseItemCategoryResponse>(
    OSP_CATEGORY_LIST_DIRECT,
    OSP_CATEGORY_LIST_PROXY,
    effectiveToken,
    {}
  );

  if (!rawResponse || !rawResponse.status || !Array.isArray(rawResponse.data)) {
    console.warn('Purchase item categories API response:', rawResponse?.message);
    return {
      success: false,
      data: [],
      message: rawResponse?.message || 'Failed to fetch purchase item categories',
    };
  }

  return {
    success: true,
    data: rawResponse.data,
    message: rawResponse.message || 'Purchase item categories fetched successfully',
  };
}

// 11. GET PURCHASE ITEM BRANDS LIST (Optionally Filtered by Category ID)
export async function fetchPurchaseItemBrands(
  token?: string,
  categoryId?: number | string
): Promise<{ success: boolean; data: PurchaseItemBrand[]; message: string }> {
  const { token: effectiveToken } = getEffectiveTokenAndUserId(token);
  const payload: Record<string, any> = {};
  if (categoryId !== undefined && categoryId !== null && categoryId !== '') {
    payload.category_id = categoryId;
    payload.purchase_item_category_id = categoryId;
  }

  const rawResponse = await fetchCrmEndpoint<PurchaseItemBrandResponse>(
    OSP_BRAND_LIST_DIRECT,
    OSP_BRAND_LIST_PROXY,
    effectiveToken,
    payload
  );

  if (!rawResponse || !rawResponse.status || !Array.isArray(rawResponse.data)) {
    console.warn('Purchase item brands API response:', rawResponse?.message);
    return {
      success: false,
      data: [],
      message: rawResponse?.message || 'Failed to fetch purchase item brands',
    };
  }

  return {
    success: true,
    data: rawResponse.data,
    message: rawResponse.message || 'Purchase item brands fetched successfully',
  };
}

export function mapApiItemToLooseFurniture(raw: any): LooseFurnitureItem {
  const id = raw.id || Math.random().toString();
  const clientName = raw.client_name || raw.clientName || 'N/A';
  const clientId =
    raw.client_sr_id && raw.client_sr_id !== '-'
      ? raw.client_sr_id
      : raw.client_id
        ? `HC${raw.client_id}`
        : raw.clientId || 'N/A';

  const uploadFiles: string[] = Array.isArray(raw.upload_file)
    ? raw.upload_file
    : typeof raw.upload_file === 'string' && raw.upload_file
      ? [raw.upload_file]
      : [];

  const fileName =
    raw.file_name ||
    raw.fileName ||
    (uploadFiles[0] ? uploadFiles[0].split('/').pop() : 'Loose Furniture File');

  return {
    id,
    clientName,
    clientId,
    client_id: raw.client_id,
    client_sr_id: raw.client_sr_id,
    client_name: raw.client_name,
    fileName,
    file_name: raw.file_name,
    status: raw.status || 'Pending',
    status_approve_by: raw.status_approve_by,
    status_approve_date: raw.status_approve_date,
    upload_file: uploadFiles,
    upload_url: raw.upload_url || '',
    remark: raw.remark || '',
    date: raw.created_date || raw.date || '',
    created_date: raw.created_date,
    updated_date: raw.updated_date,
  };
}

const LOOSE_FURNITURE_DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/client/loose_furniture_list';
const LOOSE_FURNITURE_PROXY_URL = '/crm-api/mobileapi/client/loose_furniture_list';

export interface ApiLooseFurnitureResponse {
  status: boolean;
  message?: string;
  data?: any;
  page?: number;
  total?: number;
  total_pages?: number;
}

export async function fetchLooseFurnitureList(
  token: string,
  clientId?: string | number,
  status = '',
  page = 1,
  limit = 50
): Promise<LooseFurnitureItem[]> {
  const payloadObj: Record<string, any> = {
    page,
    limit,
    client_id: clientId || '',
    status: status || '',
  };

  const rawResponse = await fetchCrmEndpoint<ApiLooseFurnitureResponse>(
    LOOSE_FURNITURE_DIRECT_URL,
    LOOSE_FURNITURE_PROXY_URL,
    token,
    payloadObj
  );

  if (!rawResponse || !rawResponse.status) {
    console.warn('Loose Furniture API response status false/empty:', rawResponse?.message);
    return [];
  }

  let list: any[] = [];
  if (Array.isArray(rawResponse.data)) {
    list = rawResponse.data;
  } else if (rawResponse.data && Array.isArray(rawResponse.data.data)) {
    list = rawResponse.data.data;
  } else if (rawResponse.data && typeof rawResponse.data === 'object') {
    const possibleArray = Object.values(rawResponse.data).find((v) => Array.isArray(v));
    if (possibleArray && Array.isArray(possibleArray)) {
      list = possibleArray;
    }
  }

  return list.map(mapApiItemToLooseFurniture);
}

export function mapApiItemToDispatch(raw: any): DispatchItem {
  const id = raw.id || Math.random().toString();
  const clientName = raw.client_name || raw.clientName || 'N/A';
  const clientId =
    raw.client_sr_id && raw.client_sr_id !== '-'
      ? raw.client_sr_id
      : raw.client_id
        ? `HC${raw.client_id}`
        : raw.clientId || 'N/A';

  const uploadFiles: string[] = Array.isArray(raw.upload_file)
    ? raw.upload_file
    : typeof raw.upload_file === 'string' && raw.upload_file
      ? [raw.upload_file]
      : [];

  const fileName =
    raw.file_name ||
    raw.fileName ||
    (uploadFiles[0] ? uploadFiles[0].split('/').pop() : 'Dispatch File');

  const queries: DispatchQuery[] = Array.isArray(raw.queries)
    ? raw.queries.map((q: any) => ({
      id: q.id || Math.random().toString(),
      query_code: q.query_code || (q.id ? `MOD-QRY-${String(q.id).padStart(5, '0')}` : ''),
      dispatch_id: q.dispatch_id || raw.id,
      client_id: q.client_id || raw.client_id,
      query_type: q.query_type || '',
      box_no: q.box_no || '',
      received_size: q.received_size || '',
      required_size: q.required_size || '',
      reason_of_requirement: q.reason_of_requirement || '',
      remarks: q.remarks || '',
      status: q.status || 'Pending',
      resolve_remarks: q.resolve_remarks || '',
      resolve_media: normalizeBom3MediaList(q.resolve_media),
      resolved_by: q.resolved_by ?? null,
      resolved_by_name: q.resolved_by_name || '',
      resolved_at: q.resolved_at || null,
      active_redispatch_id: q.active_redispatch_id ? Number(q.active_redispatch_id) : null,
      linked_redispatch: q.linked_redispatch || null,
      comments: Array.isArray(q.comments)
        ? q.comments.map((cm: any) => ({
          id: cm.id || Math.random().toString(),
          query_id: cm.query_id || q.id,
          comment_text: cm.comment_text || '',
          action_type: cm.action_type || 'Comment',
          media: normalizeBom3MediaList(cm.media),
          created_by: cm.created_by,
          comment_by_name: cm.comment_by_name || 'User',
          created_at: cm.created_at || '',
        }))
        : [],
      uploaded_by: q.uploaded_by,
      uploaded_by_name: q.uploaded_by_name || 'Staff',
      file_name: q.file_name || '',
      file_url: q.file_url || '',
      created_date: q.created_date || '',
      updated_date: q.updated_date || '',
    }))
    : [];

  return {
    id,
    client_id: raw.client_id,
    clientName,
    clientId,
    client_sr_id: raw.client_sr_id,
    client_name: raw.client_name,
    client_address: raw.client_address || raw.clientAddress || '',
    project_manager: raw.project_manager || raw.assigned_pm || raw.projectManager || '',
    itemName: fileName,
    file_name: raw.file_name,
    modular_type: raw.modular_type || '',
    parent_query_id: raw.parent_query_id ? Number(raw.parent_query_id) : null,
    parent_query_code: raw.parent_query_code || '',
    status: raw.status || 'Pending',
    status_approve_by: raw.status_approve_by,
    status_approve_by_name: raw.status_approve_by_name || '',
    status_approve_date: raw.status_approve_date,
    approve_media: normalizeBom3MediaList(raw.approve_media),
    field_dispatch_status: raw.field_dispatch_status || 'Pending',
    field_dispatch_remark: raw.field_dispatch_remark || '',
    field_dispatch_media: normalizeBom3MediaList(raw.field_dispatch_media),
    field_dispatch_by: raw.field_dispatch_by ?? null,
    field_dispatch_by_name: raw.field_dispatch_by_name || '',
    field_dispatch_at: raw.field_dispatch_at || null,
    upload_file: uploadFiles,
    upload_url: raw.upload_url || '',
    remark: raw.remark || '',
    created_date: raw.created_date,
    updated_date: raw.updated_date,
    is_return: raw.is_return,
    return_remark: raw.return_remark,
    is_recived: raw.is_recived,
    recived_date: raw.recived_date,
    received_media: normalizeBom3MediaList(raw.received_media),
    queries,
    total_queries: raw.total_queries ?? queries.length,
    imageUrl: uploadFiles[0] || 'https://images.unsplash.com/photo-1618221195710-dd6b41faaea6?auto=format&fit=crop&w=400&q=80',
    date: raw.created_date || raw.date || '',
    requestType: 'dispatch',
    dispatchType: raw.modular_type || '',
  };
}

const DISPATCH_LIST_DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/client/dispatch_list';
const DISPATCH_LIST_PROXY_URL = '/crm-api/mobileapi/client/dispatch_list';

export interface ApiDispatchListResponse {
  status: boolean;
  message?: string;
  permissions?: DispatchItemPermissions;
  data?: any;
  page?: number;
  total?: number;
  total_pages?: number;
}

export async function fetchDispatchListWithPermissions(
  token: string,
  clientId?: string | number,
  status = '',
  isRecived?: string | number,
  startDate = '',
  endDate = '',
  page = 1,
  limit = 50
): Promise<{ ok: boolean; items: DispatchItem[]; permissions?: DispatchItemPermissions }> {
  const payloadObj: Record<string, any> = { page, limit };
  if (clientId) payloadObj.client_id = clientId;
  if (status) payloadObj.status = status;
  if (isRecived !== undefined && isRecived !== '') payloadObj.is_recived = isRecived;
  if (startDate) payloadObj.start_date = startDate;
  if (endDate) payloadObj.end_date = endDate;

  const rawResponse = await fetchCrmEndpoint<ApiDispatchListResponse>(
    DISPATCH_LIST_DIRECT_URL,
    DISPATCH_LIST_PROXY_URL,
    token,
    payloadObj
  );

  if (!rawResponse || !rawResponse.status) {
    console.warn('Dispatch API response status false/empty:', rawResponse?.message);
    return { ok: false, items: [], permissions: rawResponse?.permissions };
  }

  let list: any[] = [];
  if (Array.isArray(rawResponse.data)) {
    list = rawResponse.data;
  } else if (rawResponse.data && Array.isArray(rawResponse.data.data)) {
    list = rawResponse.data.data;
  } else if (rawResponse.data && typeof rawResponse.data === 'object') {
    const possibleArray = Object.values(rawResponse.data).find((v) => Array.isArray(v));
    if (possibleArray && Array.isArray(possibleArray)) {
      list = possibleArray;
    }
  }

  return {
    ok: true,
    items: list.map(mapApiItemToDispatch),
    permissions: rawResponse.permissions,
  };
}

export async function fetchDispatchList(
  token: string,
  clientId?: string | number,
  status = '',
  isRecived?: string | number,
  startDate = '',
  endDate = '',
  page = 1,
  limit = 50
): Promise<DispatchItem[]> {
  const res = await fetchDispatchListWithPermissions(token, clientId, status, isRecived, startDate, endDate, page, limit);
  return res.items;
}

const DISPATCH_STEP_MEDIA_DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/client/upload_dispatch_item_step_media';
const DISPATCH_STEP_MEDIA_PROXY_URL = '/crm-api/mobileapi/client/upload_dispatch_item_step_media';

const DISPATCH_FIELD_CHECK_DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/client/dispatch_item_field_check';
const DISPATCH_FIELD_CHECK_PROXY_URL = '/crm-api/mobileapi/client/dispatch_item_field_check';

const DISPATCH_REQUEST_STATUS_DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/client/dispatch_request_status';
const DISPATCH_REQUEST_STATUS_PROXY_URL = '/crm-api/mobileapi/client/dispatch_request_status';

const DISPATCH_RESOLVE_MEDIA_DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/client/upload_dispatch_query_resolve_media';
const DISPATCH_RESOLVE_MEDIA_PROXY_URL = '/crm-api/mobileapi/client/upload_dispatch_query_resolve_media';

const DISPATCH_RESOLVE_QUERY_DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/client/resolve_dispatch_query';
const DISPATCH_RESOLVE_QUERY_PROXY_URL = '/crm-api/mobileapi/client/resolve_dispatch_query';

const DISPATCH_ADD_QUERY_COMMENT_DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/client/add_dispatch_query_comment';
const DISPATCH_ADD_QUERY_COMMENT_PROXY_URL = '/crm-api/mobileapi/client/add_dispatch_query_comment';

const DISPATCH_CREATE_QUERY_REDISPATCH_DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/client/create_query_redispatch';
const DISPATCH_CREATE_QUERY_REDISPATCH_PROXY_URL = '/crm-api/mobileapi/client/create_query_redispatch';

function _uploadDispatchMediaFormWithProgress(
  token: string,
  files: File[] | FileList,
  directUrl: string,
  proxyUrl: string,
  extraFields: Record<string, string | number>,
  emptyMsg: string,
  onProgress: (pct: number, loaded: number, total: number) => void,
  signal?: AbortSignal
): Promise<{ status: boolean; files?: BOM3MediaFile[]; message: string }> {
  const { token: effectiveToken, userId } = getEffectiveTokenAndUserId(token);
  const fileArray = Array.from(files || []);
  if (fileArray.length === 0) {
    return Promise.resolve({ status: false, message: emptyMsg });
  }

  const buildFormData = () => {
    const fd = new FormData();
    if (effectiveToken) fd.append('token', effectiveToken);
    if (userId) fd.append('user_id', userId);
    Object.entries(extraFields).forEach(([k, v]) => fd.append(k, String(v)));
    fileArray.forEach((f) => fd.append('step_media[]', f));
    return fd;
  };

  const sendViaUrl = (url: string) =>
    new Promise<{ status: boolean; files?: BOM3MediaFile[]; message: string; networkError?: boolean; aborted?: boolean }>((resolve) => {
      if (signal?.aborted) {
        resolve({ status: false, message: 'Upload cancelled.', aborted: true });
        return;
      }
      const xhr = new XMLHttpRequest();
      const onAbort = () => {
        try { xhr.abort(); } catch { }
      };
      if (signal) signal.addEventListener('abort', onAbort, { once: true });
      const cleanup = () => {
        if (signal) signal.removeEventListener('abort', onAbort);
      };

      xhr.open('POST', url, true);
      xhr.setRequestHeader('Accept', 'application/json');
      if (effectiveToken) {
        xhr.setRequestHeader('Authorization', effectiveToken.startsWith('Bearer ') ? effectiveToken : `Bearer ${effectiveToken}`);
        xhr.setRequestHeader('token', effectiveToken);
        xhr.setRequestHeader('X-Api-Token', effectiveToken);
      }

      xhr.upload.onprogress = (e) => {
        if (e.lengthComputable && e.total > 0) {
          const pct = Math.min(100, Math.round((e.loaded / e.total) * 100));
          onProgress(pct, e.loaded, e.total);
        }
      };

      xhr.onload = () => {
        cleanup();
        let parsed: any = null;
        try { parsed = JSON.parse(xhr.responseText || '{}'); } catch { parsed = null; }
        if (xhr.status >= 200 && xhr.status < 300 && parsed && parsed.status) {
          resolve({
            status: true,
            files: normalizeBom3MediaList(parsed.files),
            message: parsed.message || 'File(s) uploaded successfully.',
          });
        } else if (parsed && parsed.message) {
          resolve({ status: false, message: String(parsed.message) });
        } else {
          resolve({
            status: false,
            message: `Upload failed (HTTP ${xhr.status}).`,
            networkError: xhr.status === 0 || xhr.status === 404,
          });
        }
      };

      xhr.onerror = () => {
        cleanup();
        resolve({ status: false, message: 'Network error while uploading media.', networkError: true });
      };

      xhr.onabort = () => {
        cleanup();
        resolve({ status: false, message: 'Upload cancelled.', aborted: true });
      };

      xhr.send(buildFormData());
    });

  const urls = isMobileApkEnvironment() ? [directUrl, proxyUrl] : [proxyUrl, directUrl];

  return (async () => {
    for (let i = 0; i < urls.length; i++) {
      const res = await sendViaUrl(urls[i]);
      if (res.status || res.aborted || !res.networkError || i === urls.length - 1) {
        const { networkError: _n, aborted: _a, ...result } = res;
        return result;
      }
    }
    return { status: false, message: 'Upload failed.' };
  })();
}

export function uploadDispatchItemStepMediaWithProgress(
  token: string,
  files: File[] | FileList,
  designId: number | string,
  clientId: number | string,
  step: 'approve' | 'field_check' | 'status' | 'redispatch',
  onProgress: (pct: number, loaded: number, total: number) => void,
  signal?: AbortSignal
): Promise<{ status: boolean; files?: BOM3MediaFile[]; message: string }> {
  return _uploadDispatchMediaFormWithProgress(
    token,
    files,
    DISPATCH_STEP_MEDIA_DIRECT_URL,
    DISPATCH_STEP_MEDIA_PROXY_URL,
    { design_id: designId, client_id: clientId, step },
    'Please select at least one image or video file.',
    onProgress,
    signal
  );
}

export function uploadDispatchQueryResolveMediaWithProgress(
  token: string,
  files: File[] | FileList,
  queryId: number | string,
  clientId: number | string,
  onProgress: (pct: number, loaded: number, total: number) => void,
  signal?: AbortSignal
): Promise<{ status: boolean; files?: BOM3MediaFile[]; message: string }> {
  return _uploadDispatchMediaFormWithProgress(
    token,
    files,
    DISPATCH_RESOLVE_MEDIA_DIRECT_URL,
    DISPATCH_RESOLVE_MEDIA_PROXY_URL,
    { query_id: queryId, client_id: clientId },
    'Please select at least one image, video, or PDF file.',
    onProgress,
    signal
  );
}

export async function submitDispatchQueryResolve(
  token: string,
  params: {
    queryId: number | string;
    clientId: number | string;
    resolveRemarks: string;
    resolutionAction?: 'resolve' | 'redispatch';
    resolveMedia?: BOM3MediaFile[];
  }
): Promise<{ status: boolean; message: string }> {
  const res = await postBom3Json<{ status: boolean; message?: string }>(
    DISPATCH_RESOLVE_QUERY_DIRECT_URL,
    DISPATCH_RESOLVE_QUERY_PROXY_URL,
    token,
    {
      query_id: params.queryId,
      client_id: params.clientId,
      resolve_remarks: params.resolveRemarks,
      resolution_action: params.resolutionAction || 'resolve',
      resolve_media: params.resolveMedia ? JSON.stringify(params.resolveMedia) : '[]',
    }
  );
  return {
    status: Boolean(res?.status),
    message: res?.message || (res?.status ? 'Item query updated successfully.' : 'Failed to update item query.'),
  };
}

export async function addDispatchQueryComment(
  token: string,
  params: {
    queryId: number | string;
    clientId: number | string;
    commentText: string;
    commentMedia?: BOM3MediaFile[];
  }
): Promise<{ status: boolean; message: string }> {
  const res = await postBom3Json<{ status: boolean; message?: string }>(
    DISPATCH_ADD_QUERY_COMMENT_DIRECT_URL,
    DISPATCH_ADD_QUERY_COMMENT_PROXY_URL,
    token,
    {
      query_id: params.queryId,
      client_id: params.clientId,
      comment_text: params.commentText,
      comment_media: params.commentMedia ? JSON.stringify(params.commentMedia) : '[]',
    }
  );
  return {
    status: Boolean(res?.status),
    message: res?.message || (res?.status ? 'Comment added successfully.' : 'Failed to add comment.'),
  };
}

export async function createQueryRedispatch(
  token: string,
  params: {
    queryId: number | string;
    clientId: number | string;
    uploadMedia: BOM3MediaFile[];
  }
): Promise<{ status: boolean; message: string; queryCode?: string }> {
  const res = await postBom3Json<{ status: boolean; message?: string; query_code?: string }>(
    DISPATCH_CREATE_QUERY_REDISPATCH_DIRECT_URL,
    DISPATCH_CREATE_QUERY_REDISPATCH_PROXY_URL,
    token,
    {
      query_id: params.queryId,
      client_id: params.clientId,
      upload_media: JSON.stringify(params.uploadMedia || []),
    }
  );
  return {
    status: Boolean(res?.status),
    message: res?.message || (res?.status ? 'Re-Dispatch created successfully.' : 'Failed to create Re-Dispatch.'),
    queryCode: res?.query_code,
  };
}

export async function submitDispatchItemApprove(
  token: string,
  params: {
    designId: number | string;
    clientId: number | string;
    status: 'Approved' | 'Reject';
    remark?: string;
    approveMedia?: BOM3MediaFile[];
  }
): Promise<{ status: boolean; message: string }> {
  const res = await postBom3Json<{ status: boolean; message?: string }>(
    DISPATCH_REQUEST_STATUS_DIRECT_URL,
    DISPATCH_REQUEST_STATUS_PROXY_URL,
    token,
    {
      design_id: params.designId,
      client_id: params.clientId,
      status: params.status,
      remark: params.remark || '',
      approve_media: params.approveMedia ? JSON.stringify(params.approveMedia) : '[]',
    }
  );
  return {
    status: Boolean(res?.status),
    message: res?.message || (res?.status ? 'Dispatch item acceptance updated.' : 'Failed to update acceptance.'),
  };
}

export async function submitDispatchItemFieldCheck(
  token: string,
  params: {
    designId: number | string;
    clientId: number | string;
    fieldDispatchRemark: string;
    fieldDispatchMedia: BOM3MediaFile[];
  }
): Promise<{ status: boolean; message: string }> {
  const res = await postBom3Json<{ status: boolean; message?: string }>(
    DISPATCH_FIELD_CHECK_DIRECT_URL,
    DISPATCH_FIELD_CHECK_PROXY_URL,
    token,
    {
      design_id: params.designId,
      client_id: params.clientId,
      field_dispatch_remark: params.fieldDispatchRemark || '',
      field_dispatch_media: JSON.stringify(params.fieldDispatchMedia || []),
    }
  );
  return {
    status: Boolean(res?.status),
    message: res?.message || (res?.status ? 'Field Dispatcher Check completed.' : 'Failed to submit Field Dispatcher Check.'),
  };
}

export async function submitDispatchItemReceivedStatus(
  token: string,
  params: {
    designId: number | string;
    clientId: number | string;
    isReceived: 0 | 1;
    receivedDate?: string;
    receivedMedia?: BOM3MediaFile[];
  }
): Promise<{ status: boolean; message: string }> {
  const res = await postBom3Json<{ status: boolean; message?: string }>(
    DISPATCH_REQUEST_STATUS_DIRECT_URL,
    DISPATCH_REQUEST_STATUS_PROXY_URL,
    token,
    {
      design_id: params.designId,
      client_id: params.clientId,
      is_recived: params.isReceived,
      recived_date: params.receivedDate || '',
      received_media: params.receivedMedia ? JSON.stringify(params.receivedMedia) : '[]',
    }
  );
  return {
    status: Boolean(res?.status),
    message: res?.message || (res?.status ? 'Dispatch Status updated.' : 'Failed to update Dispatch Status.'),
  };
}

const UPLOAD_DISPATCH_QUERY_MEDIA_DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/client/upload_dispatch_query_media';
const UPLOAD_DISPATCH_QUERY_MEDIA_PROXY_URL = '/crm-api/mobileapi/client/upload_dispatch_query_media';

const ADD_DISPATCH_QUERY_DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/client/add_dispatch_query';
const ADD_DISPATCH_QUERY_PROXY_URL = '/crm-api/mobileapi/client/add_dispatch_query';

const BOM3_UPLOAD_QUERY_MEDIA_DIRECT = 'https://crm.hcinterior.in/mobileapi/Client/bom3_upload_query_media';
const BOM3_UPLOAD_QUERY_MEDIA_PROXY = '/crm-api/mobileapi/Client/bom3_upload_query_media';

const BOM3_ADD_QUERY_DIRECT = 'https://crm.hcinterior.in/mobileapi/Client/bom3_add_query';
const BOM3_ADD_QUERY_PROXY = '/crm-api/mobileapi/Client/bom3_add_query';

const BOM3_UPLOAD_RESOLVE_QUERY_MEDIA_DIRECT = 'https://crm.hcinterior.in/mobileapi/Client/bom3_upload_query_resolve_media';
const BOM3_UPLOAD_RESOLVE_QUERY_MEDIA_PROXY = '/crm-api/mobileapi/Client/bom3_upload_query_resolve_media';

const BOM3_RESOLVE_QUERY_DIRECT = 'https://crm.hcinterior.in/mobileapi/Client/bom3_resolve_query';
const BOM3_RESOLVE_QUERY_PROXY = '/crm-api/mobileapi/Client/bom3_resolve_query';

export interface UploadDispatchQueryMediaResult {
  status: boolean;
  file_name?: string;
  orig_name?: string;
  file_url?: string;
  ext?: string;
  size?: number;
  is_image?: boolean;
  is_video?: boolean;
  is_pdf?: boolean;
  message: string;
}

export interface AddDispatchQueryPayload {
  dispatchId: number | string;
  clientId: number | string;
  queryType: string;
  boxNo?: string;
  boxNoOrArea?: string;
  receivedSize?: string;
  requiredSize?: string;
  reasonOfRequirement?: string;
  remarks: string;
  uploadedFileName?: string;
  file?: File | null;
}

export interface BOM3QueryBatchItemPayload {
  queryType: string;
  boxNo?: string;
  boxNoOrArea?: string;
  receivedSize?: string;
  requiredSize?: string;
  reasonOfRequirement?: string;
  remarks: string;
  uploadedFileName: string;
}

export interface SubmitBOM3QueriesBatchPayload {
  dispatchId: number | string;
  clientId: number | string;
  queries: BOM3QueryBatchItemPayload[];
}

function _uploadSingleQueryFileWithProgress(
  token: string,
  file: File,
  directUrl: string,
  proxyUrl: string,
  extraFields: Record<string, string | number>,
  onProgress: (pct: number, loaded: number, total: number) => void,
  signal?: AbortSignal
): Promise<UploadDispatchQueryMediaResult> {
  const { token: effectiveToken, userId } = getEffectiveTokenAndUserId(token);

  const buildFormData = () => {
    const fd = new FormData();
    if (effectiveToken) fd.append('token', effectiveToken);
    if (userId) fd.append('user_id', userId);
    Object.entries(extraFields).forEach(([k, v]) => fd.append(k, String(v)));
    fd.append('file', file);
    return fd;
  };

  const sendViaUrl = (url: string) =>
    new Promise<UploadDispatchQueryMediaResult & { networkError?: boolean; aborted?: boolean }>((resolve) => {
      if (signal?.aborted) {
        resolve({ status: false, message: 'Upload cancelled.', aborted: true });
        return;
      }

      const xhr = new XMLHttpRequest();
      const onAbort = () => {
        try {
          xhr.abort();
        } catch (e) {
          // ignore
        }
      };

      if (signal) {
        signal.addEventListener('abort', onAbort, { once: true });
      }

      const cleanup = () => {
        if (signal) {
          signal.removeEventListener('abort', onAbort);
        }
      };

      xhr.open('POST', url, true);
      xhr.setRequestHeader('Accept', 'application/json');
      if (effectiveToken) {
        xhr.setRequestHeader('Authorization', effectiveToken.startsWith('Bearer ') ? effectiveToken : `Bearer ${effectiveToken}`);
        xhr.setRequestHeader('token', effectiveToken);
        xhr.setRequestHeader('X-Api-Token', effectiveToken);
      }

      xhr.upload.onprogress = (e) => {
        if (e.lengthComputable && e.total > 0) {
          const pct = Math.min(100, Math.round((e.loaded / e.total) * 100));
          onProgress(pct, e.loaded, e.total);
        }
      };

      xhr.onload = () => {
        cleanup();
        let parsed: any = null;
        try {
          parsed = JSON.parse(xhr.responseText || '{}');
        } catch (e) {
          parsed = null;
        }
        if (xhr.status >= 200 && xhr.status < 300 && parsed && parsed.status) {
          resolve({
            status: true,
            file_name: parsed.file_name || '',
            orig_name: parsed.orig_name || file.name,
            file_url: parsed.file_url || '',
            ext: parsed.ext || '',
            size: typeof parsed.size === 'number' ? parsed.size : undefined,
            is_image: Boolean(parsed.is_image),
            is_video: Boolean(parsed.is_video),
            is_pdf: Boolean(parsed.is_pdf),
            message: parsed.message || 'File uploaded & processed successfully.',
          });
        } else if (parsed && parsed.message) {
          resolve({ status: false, message: String(parsed.message) });
        } else {
          resolve({
            status: false,
            message: `Upload failed (HTTP ${xhr.status}).`,
            networkError: xhr.status === 0 || xhr.status === 404,
          });
        }
      };

      xhr.onerror = () => {
        cleanup();
        resolve({ status: false, message: 'Network error while uploading file.', networkError: true });
      };

      xhr.onabort = () => {
        cleanup();
        resolve({ status: false, message: 'Upload cancelled.', aborted: true });
      };

      xhr.send(buildFormData());
    });

  const urls = isMobileApkEnvironment() ? [directUrl, proxyUrl] : [proxyUrl, directUrl];

  return (async () => {
    for (let i = 0; i < urls.length; i++) {
      const res = await sendViaUrl(urls[i]);
      if (res.status || res.aborted || !res.networkError || i === urls.length - 1) {
        const { networkError: _n, aborted: _a, ...result } = res;
        return result;
      }
    }
    return { status: false, message: 'File upload failed.' };
  })();
}

async function _postStructuredQueryForm(
  token: string,
  directUrl: string,
  proxyUrl: string,
  idFieldName: string,
  payload: AddDispatchQueryPayload
): Promise<{ status: boolean; message?: string; data?: any; query?: any }> {
  const { token: effectiveToken, userId } = getEffectiveTokenAndUserId(token);

  const buildFormData = () => {
    const formData = new FormData();
    if (effectiveToken) formData.append('token', effectiveToken);
    if (userId) formData.append('user_id', userId);
    formData.append(idFieldName, String(payload.dispatchId));
    formData.append('client_id', String(payload.clientId));
    formData.append('query_type', payload.queryType || '');
    if (payload.boxNo) formData.append('box_no', payload.boxNo);
    if (payload.boxNoOrArea) formData.append('box_no_or_area', payload.boxNoOrArea);
    if (payload.receivedSize) formData.append('received_size', payload.receivedSize);
    if (payload.requiredSize) formData.append('required_size', payload.requiredSize);
    if (payload.reasonOfRequirement) formData.append('reason_of_requirement', payload.reasonOfRequirement);
    formData.append('remarks', payload.remarks || '');
    if (payload.uploadedFileName) {
      formData.append('uploaded_file_name', payload.uploadedFileName);
    } else if (payload.file) {
      formData.append('file', payload.file);
    }
    return formData;
  };

  const headers: Record<string, string> = { Accept: 'application/json' };
  if (effectiveToken) {
    headers['Authorization'] = effectiveToken.startsWith('Bearer ') ? effectiveToken : `Bearer ${effectiveToken}`;
    headers['token'] = effectiveToken;
    headers['X-Api-Token'] = effectiveToken;
  }

  const urls = isMobileApkEnvironment() ? [directUrl, proxyUrl] : [proxyUrl, directUrl];

  for (let i = 0; i < urls.length; i++) {
    try {
      const res = await fetch(urls[i], {
        method: 'POST',
        headers,
        body: buildFormData(),
      });
      const parsed = await safeParseJson<any>(res);
      if (parsed && typeof parsed === 'object') {
        return parsed;
      }
      if (res.status !== 404 && i === urls.length - 1) {
        return { status: false, message: `Server returned HTTP ${res.status}` };
      }
    } catch (e) {
      console.warn(`POST ${urls[i]} failed:`, e);
    }
  }

  return { status: false, message: 'Failed to submit query' };
}

export function uploadDispatchQueryMediaWithProgress(
  token: string,
  file: File,
  dispatchId: number | string,
  clientId: number | string,
  onProgress: (pct: number, loaded: number, total: number) => void,
  signal?: AbortSignal
): Promise<UploadDispatchQueryMediaResult> {
  return _uploadSingleQueryFileWithProgress(
    token,
    file,
    UPLOAD_DISPATCH_QUERY_MEDIA_DIRECT_URL,
    UPLOAD_DISPATCH_QUERY_MEDIA_PROXY_URL,
    { dispatch_id: dispatchId, client_id: clientId },
    onProgress,
    signal
  );
}

export async function addDispatchQuery(
  token: string,
  payload: AddDispatchQueryPayload
): Promise<{ status: boolean; message?: string; data?: any }> {
  return _postStructuredQueryForm(
    token,
    ADD_DISPATCH_QUERY_DIRECT_URL,
    ADD_DISPATCH_QUERY_PROXY_URL,
    'dispatch_id',
    payload
  );
}

export async function submitDispatchQueriesBatch(
  token: string,
  payload: SubmitBOM3QueriesBatchPayload
): Promise<{ status: boolean; message: string; inserted_count?: number; items?: any[]; data?: any }> {
  const { token: effectiveToken, userId } = getEffectiveTokenAndUserId(token);

  const normalizedQueries = payload.queries.map((q) => ({
    query_type: q.queryType || '',
    box_no: q.boxNo || '',
    box_no_or_area: q.boxNoOrArea || '',
    received_size: q.receivedSize || '',
    required_size: q.requiredSize || '',
    reason_of_requirement: q.reasonOfRequirement || '',
    remarks: q.remarks || '',
    uploaded_file_name: q.uploadedFileName || '',
  }));

  const buildFormData = () => {
    const formData = new FormData();
    if (effectiveToken) formData.append('token', effectiveToken);
    if (userId) formData.append('user_id', userId);
    formData.append('dispatch_id', String(payload.dispatchId));
    formData.append('client_id', String(payload.clientId));
    formData.append('queries_json', JSON.stringify(normalizedQueries));
    return formData;
  };

  const headers: Record<string, string> = { Accept: 'application/json' };
  if (effectiveToken) {
    headers['Authorization'] = effectiveToken.startsWith('Bearer ') ? effectiveToken : `Bearer ${effectiveToken}`;
    headers['token'] = effectiveToken;
    headers['X-Api-Token'] = effectiveToken;
  }

  const urls = isMobileApkEnvironment()
    ? [ADD_DISPATCH_QUERY_DIRECT_URL, ADD_DISPATCH_QUERY_PROXY_URL]
    : [ADD_DISPATCH_QUERY_PROXY_URL, ADD_DISPATCH_QUERY_DIRECT_URL];

  for (let i = 0; i < urls.length; i++) {
    try {
      const res = await fetch(urls[i], {
        method: 'POST',
        headers,
        body: buildFormData(),
      });
      const parsed = await safeParseJson<any>(res);
      if (parsed && typeof parsed === 'object') {
        return {
          status: Boolean(parsed.status),
          message: parsed.message || (parsed.status ? 'Dispatch queries added successfully.' : 'Failed to submit dispatch queries.'),
          inserted_count: parsed.inserted_count,
          items: Array.isArray(parsed.items) ? parsed.items : undefined,
          data: parsed.data,
        };
      }
      if (res.status !== 404 && i === urls.length - 1) {
        return { status: false, message: `Server returned HTTP ${res.status}` };
      }
    } catch (e) {
      console.warn(`POST ${urls[i]} failed:`, e);
    }
  }

  return { status: false, message: 'Failed to submit dispatch queries.' };
}

export function uploadBOM3QueryMediaWithProgress(
  token: string,
  file: File,
  bom3DispatchId: number | string,
  clientId: number | string,
  onProgress: (pct: number, loaded: number, total: number) => void,
  signal?: AbortSignal
): Promise<UploadDispatchQueryMediaResult> {
  return _uploadSingleQueryFileWithProgress(
    token,
    file,
    BOM3_UPLOAD_QUERY_MEDIA_DIRECT,
    BOM3_UPLOAD_QUERY_MEDIA_PROXY,
    { bom3_dispatch_id: bom3DispatchId, client_id: clientId },
    onProgress,
    signal
  );
}

export async function submitBOM3Query(
  token: string,
  payload: AddDispatchQueryPayload
): Promise<{ status: boolean; message: string; query?: any }> {
  const res = await _postStructuredQueryForm(
    token,
    BOM3_ADD_QUERY_DIRECT,
    BOM3_ADD_QUERY_PROXY,
    'bom3_dispatch_id',
    payload
  );
  return {
    status: Boolean(res?.status),
    message: res?.message || (res?.status ? 'BOM 3 Query added successfully.' : 'Failed to submit BOM 3 query.'),
    query: res?.query,
  };
}

export async function submitBOM3QueriesBatch(
  token: string,
  payload: SubmitBOM3QueriesBatchPayload
): Promise<{ status: boolean; message: string; inserted_count?: number; items?: any[] }> {
  const { token: effectiveToken, userId } = getEffectiveTokenAndUserId(token);

  const normalizedQueries = payload.queries.map((q) => ({
    query_type: q.queryType || '',
    box_no: q.boxNo || '',
    box_no_or_area: q.boxNoOrArea || '',
    received_size: q.receivedSize || '',
    required_size: q.requiredSize || '',
    reason_of_requirement: q.reasonOfRequirement || '',
    remarks: q.remarks || '',
    uploaded_file_name: q.uploadedFileName || '',
  }));

  const buildFormData = () => {
    const formData = new FormData();
    if (effectiveToken) formData.append('token', effectiveToken);
    if (userId) formData.append('user_id', userId);
    formData.append('bom3_dispatch_id', String(payload.dispatchId));
    formData.append('client_id', String(payload.clientId));
    formData.append('queries_json', JSON.stringify(normalizedQueries));
    return formData;
  };

  const headers: Record<string, string> = { Accept: 'application/json' };
  if (effectiveToken) {
    headers['Authorization'] = effectiveToken.startsWith('Bearer ') ? effectiveToken : `Bearer ${effectiveToken}`;
    headers['token'] = effectiveToken;
    headers['X-Api-Token'] = effectiveToken;
  }

  const urls = isMobileApkEnvironment()
    ? [BOM3_ADD_QUERY_DIRECT, BOM3_ADD_QUERY_PROXY]
    : [BOM3_ADD_QUERY_PROXY, BOM3_ADD_QUERY_DIRECT];

  for (let i = 0; i < urls.length; i++) {
    try {
      const res = await fetch(urls[i], {
        method: 'POST',
        headers,
        body: buildFormData(),
      });
      const parsed = await safeParseJson<any>(res);
      if (parsed && typeof parsed === 'object') {
        return {
          status: Boolean(parsed.status),
          message: parsed.message || (parsed.status ? 'BOM 3 Queries submitted successfully.' : 'Failed to submit BOM 3 queries.'),
          inserted_count: parsed.inserted_count,
          items: Array.isArray(parsed.items) ? parsed.items : undefined,
        };
      }
      if (res.status !== 404 && i === urls.length - 1) {
        return { status: false, message: `Server returned HTTP ${res.status}` };
      }
    } catch (e) {
      console.warn(`POST ${urls[i]} failed:`, e);
    }
  }

  return { status: false, message: 'Failed to submit BOM 3 queries.' };
}

export function uploadBOM3QueryResolveMediaWithProgress(
  token: string,
  files: File[] | FileList,
  queryId: number | string,
  clientId: number | string,
  onProgress: (pct: number, loaded: number, total: number) => void,
  signal?: AbortSignal
): Promise<{ status: boolean; files?: BOM3MediaFile[]; message: string }> {
  return _uploadDispatchMediaFormWithProgress(
    token,
    files,
    BOM3_UPLOAD_RESOLVE_QUERY_MEDIA_DIRECT,
    BOM3_UPLOAD_RESOLVE_QUERY_MEDIA_PROXY,
    { query_id: queryId, client_id: clientId },
    'Please select at least one image, video, or PDF file.',
    onProgress,
    signal
  );
}

export async function submitBOM3QueryResolve(
  token: string,
  params: {
    queryId: number | string;
    clientId: number | string;
    resolveRemarks: string;
    resolveMedia?: BOM3MediaFile[];
    resolutionAction?: 'resolve' | 'redispatch';
  }
): Promise<{ status: boolean; message: string }> {
  const res = await postBom3Json<{ status: boolean; message?: string }>(
    BOM3_RESOLVE_QUERY_DIRECT,
    BOM3_RESOLVE_QUERY_PROXY,
    token,
    {
      query_id: params.queryId,
      client_id: params.clientId,
      resolve_remarks: params.resolveRemarks,
      resolution_action: params.resolutionAction || 'resolve',
      resolve_media: params.resolveMedia ? JSON.stringify(params.resolveMedia) : '[]',
    }
  );
  return {
    status: Boolean(res?.status),
    message: res?.message || (res?.status ? 'BOM 3 item query updated successfully.' : 'Failed to update BOM 3 item query.'),
  };
}

const BOM3_UPLOAD_STEP_MEDIA_DIRECT = 'https://crm.hcinterior.in/mobileapi/Client/bom3_upload_step_media';
const BOM3_UPLOAD_STEP_MEDIA_PROXY = '/crm-api/mobileapi/Client/bom3_upload_step_media';

const BOM3_ADD_QUERY_COMMENT_DIRECT = 'https://crm.hcinterior.in/mobileapi/Client/bom3_add_query_comment';
const BOM3_ADD_QUERY_COMMENT_PROXY = '/crm-api/mobileapi/Client/bom3_add_query_comment';

const BOM3_CREATE_QUERY_REDISPATCH_DIRECT = 'https://crm.hcinterior.in/mobileapi/Client/bom3_create_query_redispatch';
const BOM3_CREATE_QUERY_REDISPATCH_PROXY = '/crm-api/mobileapi/Client/bom3_create_query_redispatch';

export function uploadBOM3StepMediaWithProgress(
  token: string,
  files: File[] | FileList,
  clientId: number | string,
  onProgress: (pct: number, loaded: number, total: number) => void,
  signal?: AbortSignal
): Promise<{ status: boolean; files?: BOM3MediaFile[]; message: string }> {
  return _uploadDispatchMediaFormWithProgress(
    token,
    files,
    BOM3_UPLOAD_STEP_MEDIA_DIRECT,
    BOM3_UPLOAD_STEP_MEDIA_PROXY,
    { client_id: clientId },
    'Please select at least one image, video, or PDF file.',
    onProgress,
    signal
  );
}

export async function addBOM3QueryComment(
  token: string,
  params: {
    queryId: number | string;
    clientId: number | string;
    commentText: string;
    commentMedia?: BOM3MediaFile[];
  }
): Promise<{ status: boolean; message: string }> {
  const res = await postBom3Json<{ status: boolean; message?: string }>(
    BOM3_ADD_QUERY_COMMENT_DIRECT,
    BOM3_ADD_QUERY_COMMENT_PROXY,
    token,
    {
      query_id: params.queryId,
      client_id: params.clientId,
      comment_text: params.commentText,
      comment_media: params.commentMedia ? JSON.stringify(params.commentMedia) : '[]',
    }
  );
  return {
    status: Boolean(res?.status),
    message: res?.message || (res?.status ? 'Comment added successfully.' : 'Failed to add comment.'),
  };
}

export async function createBOM3QueryRedispatch(
  token: string,
  params: {
    queryId: number | string;
    clientId: number | string;
    noOfBox: string;
    uploadMedia: BOM3MediaFile[];
  }
): Promise<{ status: boolean; message: string; queryCode?: string }> {
  const res = await postBom3Json<{ status: boolean; message?: string; query_code?: string }>(
    BOM3_CREATE_QUERY_REDISPATCH_DIRECT,
    BOM3_CREATE_QUERY_REDISPATCH_PROXY,
    token,
    {
      query_id: params.queryId,
      client_id: params.clientId,
      no_of_box: params.noOfBox,
      upload_media: JSON.stringify(params.uploadMedia || []),
    }
  );
  return {
    status: Boolean(res?.status),
    message: res?.message || (res?.status ? 'BOM 3 Re-Dispatch created successfully.' : 'Failed to create BOM 3 Re-Dispatch.'),
    queryCode: res?.query_code,
  };
}

export function mapApiItemToBOM(raw: any): BOMRecord {
  let uploadFiles: string[] = [];
  if (Array.isArray(raw.upload_file)) {
    uploadFiles = raw.upload_file.map((f: any) => String(f));
  } else if (typeof raw.upload_file === 'string' && raw.upload_file) {
    uploadFiles = [raw.upload_file];
  }

  const img = uploadFiles[0] || raw.upload_url || '';

  const rawChildren = Array.isArray(raw.children) ? raw.children : [];
  const mappedChildren = rawChildren.map(mapApiItemToBOM);

  return {
    id: String(raw.id),
    clientId: raw.client_sr_id || (raw.client_id ? `HC${raw.client_id}` : ''),
    client_id: raw.client_id,
    clientName: raw.client_name || '',
    client_sr_id: raw.client_sr_id || '',
    fileName: raw.file_name || 'BOM',
    category: raw.category || 'Category 1',
    type: raw.type || 'BOM',
    fileUrl: img || '#',
    imageUrl: img || undefined,
    date: raw.created_date || raw.date || '',
    status: raw.status || 'Accepted',
    parentId: raw.parent_bom_id ? String(raw.parent_bom_id) : undefined,
    children: mappedChildren,
    remark: raw.remark || '',
    upload_file: uploadFiles,
    vendor: raw.vendor || '',
    design_type: raw.design_type || '',
  };
}

const BOM_LIST_DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/client/bom_list';
const BOM_LIST_PROXY_URL = '/crm-api/mobileapi/client/bom_list';

export interface ApiBOMListResponse {
  status: boolean;
  message?: string;
  data?: any;
  page?: number;
  total?: number;
  total_pages?: number;
}

export async function fetchBOMList(
  token: string,
  clientId?: string | number,
  status = '',
  startDate = '',
  endDate = '',
  page = 1,
  limit = 50
): Promise<BOMRecord[]> {
  const payloadObj: Record<string, any> = { page, limit };
  if (clientId) payloadObj.client_id = clientId;
  if (status) payloadObj.status = status;
  if (startDate) payloadObj.start_date = startDate;
  if (endDate) payloadObj.end_date = endDate;

  const rawResponse = await fetchCrmEndpoint<ApiBOMListResponse>(
    BOM_LIST_DIRECT_URL,
    BOM_LIST_PROXY_URL,
    token,
    payloadObj
  );

  if (!rawResponse || !rawResponse.status) {
    console.warn('BOM API response status false/empty:', rawResponse?.message);
    return [];
  }

  let list: any[] = [];
  if (Array.isArray(rawResponse.data)) {
    list = rawResponse.data;
  } else if (rawResponse.data && Array.isArray(rawResponse.data.data)) {
    list = rawResponse.data.data;
  } else if (rawResponse.data && typeof rawResponse.data === 'object') {
    const possibleArray = Object.values(rawResponse.data).find((v) => Array.isArray(v));
    if (possibleArray && Array.isArray(possibleArray)) {
      list = possibleArray;
    }
  }

  return list.map(mapApiItemToBOM);
}

const BOQ_LIST_DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/Client/boq_list';
const BOQ_LIST_PROXY_URL = '/crm-api/mobileapi/Client/boq_list';

export async function fetchBoqList(
  token: string,
  clientId: number | string,
  page = 1,
  limit = 20
): Promise<ApiBoqListResponse | null> {
  const headers: Record<string, string> = {
    'Content-Type': 'application/json',
  };

  if (token) {
    headers['Authorization'] = token.startsWith('Bearer ') ? token : `Bearer ${token}`;
    headers['token'] = token;
    headers['X-Api-Token'] = token;
  }

  const payload = JSON.stringify({
    client_id: clientId,
    page,
    limit,
    token,
  });

  try {
    const res = await fetch(BOQ_LIST_PROXY_URL, {
      method: 'POST',
      headers,
      body: payload,
    });
    const data = await safeParseJson<ApiBoqListResponse>(res);
    if (data && typeof data.status !== 'undefined') {
      return data;
    }
  } catch (e) {
    console.warn('Proxy fetch BOQ list failed:', e);
  }

  try {
    const res = await fetch(BOQ_LIST_DIRECT_URL, {
      method: 'POST',
      headers,
      body: payload,
    });
    const data = await safeParseJson<ApiBoqListResponse>(res);
    if (data && typeof data.status !== 'undefined') {
      return data;
    }
  } catch (e) {
    console.warn('Direct fetch BOQ list failed:', e);
  }

  return null;
}


const EXECUTION_TIMELINE_DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/Client/execution_timeline';
const EXECUTION_TIMELINE_PROXY_URL = '/crm-api/mobileapi/Client/execution_timeline';

const UPDATE_TIMELINE_DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/Client/update_timeline';
const UPDATE_TIMELINE_PROXY_URL = '/crm-api/mobileapi/Client/update_timeline';

export async function fetchExecutionTimeline(
  token: string,
  clientId: number | string
): Promise<ApiExecutionTimelineResponse | null> {
  const headers: Record<string, string> = {
    'Content-Type': 'application/json',
  };

  if (token) {
    headers['Authorization'] = token.startsWith('Bearer ') ? token : `Bearer ${token}`;
    headers['token'] = token;
    headers['X-Api-Token'] = token;
  }

  const clientIdNum = typeof clientId === 'number' ? clientId : parseInt(String(clientId).replace(/\D/g, ''), 10) || 531;

  const payload = JSON.stringify({
    token,
    client_id: clientIdNum,
  });

  try {
    const res = await fetch(EXECUTION_TIMELINE_PROXY_URL, {
      method: 'POST',
      headers,
      body: payload,
    });
    const data = await safeParseJson<ApiExecutionTimelineResponse>(res);
    if (data && typeof data.status !== 'undefined') {
      return data;
    }
  } catch (e) {
    console.warn('Proxy fetch execution timeline failed:', e);
  }

  try {
    const res = await fetch(EXECUTION_TIMELINE_DIRECT_URL, {
      method: 'POST',
      headers,
      body: payload,
    });
    const data = await safeParseJson<ApiExecutionTimelineResponse>(res);
    if (data && typeof data.status !== 'undefined') {
      return data;
    }
  } catch (e) {
    console.warn('Direct fetch execution timeline failed:', e);
  }

  return null;
}


export async function updateExecutionTimeline(
  token: string,
  clientId: number | string,
  tasks: ApiUpdateTimelineTaskPayload[]
): Promise<ApiUpdateTimelineResponse | null> {
  const headers: Record<string, string> = {
    'Content-Type': 'application/json',
  };

  if (token) {
    headers['Authorization'] = token.startsWith('Bearer ') ? token : `Bearer ${token}`;
    headers['token'] = token;
    headers['X-Api-Token'] = token;
  }

  const clientIdNum = typeof clientId === 'number' ? clientId : parseInt(String(clientId).replace(/\D/g, ''), 10) || 531;

  const payload = JSON.stringify({
    token,
    client_id: clientIdNum,
    tasks,
  });

  try {
    const res = await fetch(UPDATE_TIMELINE_PROXY_URL, {
      method: 'POST',
      headers,
      body: payload,
    });
    const data = await safeParseJson<ApiUpdateTimelineResponse>(res);
    if (data && typeof data.status !== 'undefined') {
      return data;
    }
  } catch (e) {
    console.warn('Proxy update execution timeline failed:', e);
  }

  try {
    const res = await fetch(UPDATE_TIMELINE_DIRECT_URL, {
      method: 'POST',
      headers,
      body: payload,
    });
    const data = await safeParseJson<ApiUpdateTimelineResponse>(res);
    if (data && typeof data.status !== 'undefined') {
      return data;
    }
  } catch (e) {
    console.warn('Direct update execution timeline failed:', e);
  }

  return null;
}


/*
 ============================================================
 JOB ORDER CLIENT APIS (Mobile App)
 ============================================================
*/

const LATEST_BOQ_JO_DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/Client/get_latest_boq_items_for_job_order';
const LATEST_BOQ_JO_PROXY_URL = '/crm-api/mobileapi/Client/get_latest_boq_items_for_job_order';

export async function fetchLatestBoqForJobOrder(
  token: string,
  clientId: number | string
): Promise<LatestBoqForJobOrderResponse | null> {
  const headers: Record<string, string> = { 'Content-Type': 'application/json' };
  if (token) {
    headers['Authorization'] = token.startsWith('Bearer ') ? token : `Bearer ${token}`;
    headers['token'] = token;
    headers['X-Api-Token'] = token;
  }

  const payload = JSON.stringify({ token, client_id: clientId });

  try {
    const res = await fetch(LATEST_BOQ_JO_PROXY_URL, { method: 'POST', headers, body: payload });
    const data = await safeParseJson<LatestBoqForJobOrderResponse>(res);
    if (data && typeof data.status !== 'undefined') return data;
  } catch (e) {
    console.warn('Proxy fetch latest BOQ for Job Order failed:', e);
  }

  try {
    const res = await fetch(LATEST_BOQ_JO_DIRECT_URL, { method: 'POST', headers, body: payload });
    const data = await safeParseJson<LatestBoqForJobOrderResponse>(res);
    if (data && typeof data.status !== 'undefined') return data;
  } catch (e) {
    console.warn('Direct fetch latest BOQ for Job Order failed:', e);
  }

  return null;
}


const CREATE_JOB_ORDER_DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/Client/create_job_order';
const CREATE_JOB_ORDER_PROXY_URL = '/crm-api/mobileapi/Client/create_job_order';

export interface CreateJobOrderAppPayload {
  client_id: number | string;
  proposal_id: number;
  selected_item_ids: number[];
  order_title?: string;
  notes?: string;
}

export async function createJobOrderFromApp(
  token: string,
  payload: CreateJobOrderAppPayload
): Promise<CreateJobOrderResponse | null> {
  const headers: Record<string, string> = { 'Content-Type': 'application/json' };
  if (token) {
    headers['Authorization'] = token.startsWith('Bearer ') ? token : `Bearer ${token}`;
    headers['token'] = token;
    headers['X-Api-Token'] = token;
  }

  const body = JSON.stringify({
    ...payload,
    token,
  });

  try {
    const res = await fetch(CREATE_JOB_ORDER_PROXY_URL, { method: 'POST', headers, body });
    const data = await safeParseJson<CreateJobOrderResponse>(res);
    if (data && typeof data.status !== 'undefined') return data;
  } catch (e) {
    console.warn('Proxy create job order failed:', e);
  }

  try {
    const res = await fetch(CREATE_JOB_ORDER_DIRECT_URL, { method: 'POST', headers, body });
    const data = await safeParseJson<CreateJobOrderResponse>(res);
    if (data && typeof data.status !== 'undefined') return data;
  } catch (e) {
    console.warn('Direct create job order failed:', e);
  }

  return null;
}


const CLIENT_JOB_ORDERS_DIRECT_URL = 'https://crm.hcinterior.in/mobileapi/Client/get_client_job_orders';
const CLIENT_JOB_ORDERS_PROXY_URL = '/crm-api/mobileapi/Client/get_client_job_orders';

export interface FetchJobOrdersParams {
  clientId?: number | string;
  vendorId?: number | string;
  status?: string;
  search?: string;
}

export async function fetchClientJobOrders(
  token: string,
  paramsOrClientId?: number | string | FetchJobOrdersParams
): Promise<ClientJobOrdersResponse | null> {
  const headers: Record<string, string> = { 'Content-Type': 'application/json' };
  if (token) {
    headers['Authorization'] = token.startsWith('Bearer ') ? token : `Bearer ${token}`;
    headers['token'] = token;
    headers['X-Api-Token'] = token;
  }

  let requestBody: Record<string, any> = { token };
  if (typeof paramsOrClientId === 'object' && paramsOrClientId !== null) {
    if (paramsOrClientId.clientId) requestBody.client_id = paramsOrClientId.clientId;
    if (typeof paramsOrClientId.vendorId !== 'undefined') requestBody.vendor_id = paramsOrClientId.vendorId;
    if (paramsOrClientId.status) requestBody.status = paramsOrClientId.status;
    if (paramsOrClientId.search) requestBody.search = paramsOrClientId.search;
  } else if (typeof paramsOrClientId !== 'undefined') {
    requestBody.client_id = paramsOrClientId;
  }

  const payload = JSON.stringify(requestBody);

  try {
    const res = await fetch(CLIENT_JOB_ORDERS_PROXY_URL, { method: 'POST', headers, body: payload });
    const data = await safeParseJson<ClientJobOrdersResponse>(res);
    if (data && typeof data.status !== 'undefined') return data;
  } catch (e) {
    console.warn('Proxy fetch client job orders failed:', e);
  }

  try {
    const res = await fetch(CLIENT_JOB_ORDERS_DIRECT_URL, { method: 'POST', headers, body: payload });
    const data = await safeParseJson<ClientJobOrdersResponse>(res);
    if (data && typeof data.status !== 'undefined') return data;
  } catch (e) {
    console.warn('Direct fetch client job orders failed:', e);
  }

  return null;
}

// ============================================================================
// BOM 3 DISPATCH MOBILE WORKFLOW APIs (STEPS 2 - 5; STEP 1 IS WEB-ONLY)
// ============================================================================

const BOM3_DATA_DIRECT = 'https://crm.hcinterior.in/mobileapi/Client/bom3_dispatch_data';
const BOM3_DATA_PROXY = '/crm-api/mobileapi/Client/bom3_dispatch_data';

const BOM3_UPLOAD_REJECT_DIRECT = 'https://crm.hcinterior.in/mobileapi/Client/bom3_upload_reject_media';
const BOM3_UPLOAD_REJECT_PROXY = '/crm-api/mobileapi/Client/bom3_upload_reject_media';

const BOM3_FACTORY_VERIFY_DIRECT = 'https://crm.hcinterior.in/mobileapi/Client/bom3_factory_verify';
const BOM3_FACTORY_VERIFY_PROXY = '/crm-api/mobileapi/Client/bom3_factory_verify';

const BOM3_FIELD_DISPATCH_DIRECT = 'https://crm.hcinterior.in/mobileapi/Client/bom3_field_dispatch';
const BOM3_FIELD_DISPATCH_PROXY = '/crm-api/mobileapi/Client/bom3_field_dispatch';

const BOM3_MARK_RECEIVED_DIRECT = 'https://crm.hcinterior.in/mobileapi/Client/bom3_mark_received';
const BOM3_MARK_RECEIVED_PROXY = '/crm-api/mobileapi/Client/bom3_mark_received';

const BOM3_REPORT_PENDENCY_DIRECT = 'https://crm.hcinterior.in/mobileapi/Client/bom3_report_pendency';
const BOM3_REPORT_PENDENCY_PROXY = '/crm-api/mobileapi/Client/bom3_report_pendency';

const BOM3_RESOLVE_PENDENCY_DIRECT = 'https://crm.hcinterior.in/mobileapi/Client/bom3_resolve_pendency';
const BOM3_RESOLVE_PENDENCY_PROXY = '/crm-api/mobileapi/Client/bom3_resolve_pendency';

function normalizeBom3MediaUrl(urlOrPath?: string | null): string {
  if (!urlOrPath) return '';
  if (urlOrPath.startsWith('http://') || urlOrPath.startsWith('https://')) {
    return urlOrPath;
  }
  return `https://crm.hcinterior.in/${urlOrPath.replace(/^\/+/, '')}`;
}

function normalizeBom3MediaList(list: any): BOM3MediaFile[] {
  if (!Array.isArray(list)) return [];
  return list
    .filter((f: any) => f && (f.url || f.path))
    .map((f: any) => ({
      fileName: String(f.fileName || f.file_name || 'file'),
      savedName: f.savedName || f.saved_name,
      path: String(f.path || ''),
      url: normalizeBom3MediaUrl(f.url || f.path),
      ext: f.ext,
      size: typeof f.size === 'number' ? f.size : Number(f.size || 0),
      is_image: Boolean(f.is_image),
      is_video: Boolean(f.is_video),
    }));
}

async function postBom3Json<T>(
  directUrl: string,
  proxyUrl: string,
  providedToken: string,
  payload: Record<string, any>
): Promise<T | null> {
  const { token, userId } = getEffectiveTokenAndUserId(providedToken);
  const body = JSON.stringify({
    token,
    user_id: userId,
    ...payload,
  });

  const headers: Record<string, string> = {
    'Accept': 'application/json',
    'Content-Type': 'application/json',
  };
  if (token) {
    headers['Authorization'] = token.startsWith('Bearer ') ? token : `Bearer ${token}`;
    headers['token'] = token;
  }

  const urls = isMobileApkEnvironment() ? [directUrl, proxyUrl] : [proxyUrl, directUrl];
  for (const url of urls) {
    try {
      const res = await fetch(url, { method: 'POST', headers, body });
      const parsed = await safeParseJson<T>(res);
      if (parsed && typeof (parsed as any).status !== 'undefined') {
        return parsed;
      }
    } catch (e) {
      console.warn(`BOM 3 request failed (${url}):`, e);
    }
  }
  return null;
}

export async function fetchBOM3DispatchData(
  token: string,
  params?: { clientId?: number | string | null; search?: string }
): Promise<BOM3DispatchDataResponse | null> {
  const payload: Record<string, any> = {};
  if (params?.clientId && params.clientId !== 'all') {
    payload.client_id = Number(params.clientId);
  }
  if (params?.search) {
    payload.search = params.search;
  }

  const res = await postBom3Json<BOM3DispatchDataResponse>(
    BOM3_DATA_DIRECT,
    BOM3_DATA_PROXY,
    token,
    payload
  );

  if (!res) return null;

  const mapBom3Query = (q: any) => ({
    ...q,
    query_code: q.query_code || (q.id ? `BOM3-QRY-${String(q.id).padStart(5, '0')}` : ''),
    file_url: q.file_url ? normalizeBom3MediaUrl(q.file_url) : (q.file_name ? normalizeBom3MediaUrl(`uploads/${q.file_name}`) : null),
    resolve_media: normalizeBom3MediaList(q.resolve_media),
    active_redispatch_id: q.active_redispatch_id ? Number(q.active_redispatch_id) : null,
    linked_redispatch: q.linked_redispatch || null,
    comments: Array.isArray(q.comments)
      ? q.comments.map((cm: any) => ({
        id: cm.id || Math.random().toString(),
        query_id: cm.query_id || q.id,
        comment_text: cm.comment_text || '',
        action_type: cm.action_type || 'Comment',
        media: normalizeBom3MediaList(cm.media),
        created_by: cm.created_by,
        comment_by_name: cm.comment_by_name || 'User',
        created_at: cm.created_at || '',
      }))
      : [],
  });

  if (Array.isArray(res.dispatches)) {
    res.dispatches = res.dispatches.map((d) => ({
      ...d,
      parent_query_id: d.parent_query_id ? Number(d.parent_query_id) : null,
      parent_query_code: d.parent_query_code || '',
      pdf_file_url: d.pdf_file_url ? normalizeBom3MediaUrl(d.pdf_file_url) : (d.pdf_file ? normalizeBom3MediaUrl(d.pdf_file) : null),
      box_photos: normalizeBom3MediaList(d.box_photos),
      factory_reject_media: normalizeBom3MediaList(d.factory_reject_media),
      field_photos: normalizeBom3MediaList(d.field_photos),
      queries: Array.isArray(d.queries) ? d.queries.map(mapBom3Query) : [],
    }));
  }
  if (Array.isArray(res.queries_list)) {
    res.queries_list = res.queries_list.map(mapBom3Query);
  }
  return res;
}

export function uploadBOM3RejectMediaWithProgress(
  token: string,
  clientId: number,
  dispatchId: number,
  files: File[] | FileList,
  onProgress: (percent: number, loadedBytes: number, totalBytes: number) => void
): Promise<{ status: boolean; files?: BOM3MediaFile[]; message: string }> {
  const { token: effectiveToken, userId } = getEffectiveTokenAndUserId(token);
  const fileArray = Array.from(files || []);
  if (fileArray.length === 0) {
    return Promise.resolve({ status: false, message: 'Please select at least one image or video file.' });
  }

  const buildFormData = () => {
    const fd = new FormData();
    fd.append('token', effectiveToken);
    fd.append('user_id', userId);
    fd.append('client_id', String(clientId));
    fd.append('dispatch_id', String(dispatchId));
    fileArray.forEach((f) => fd.append('reject_media[]', f));
    return fd;
  };

  const sendViaUrl = (url: string) =>
    new Promise<{ status: boolean; files?: BOM3MediaFile[]; message: string; networkError?: boolean }>((resolve) => {
      const xhr = new XMLHttpRequest();
      xhr.open('POST', url, true);
      xhr.setRequestHeader('Accept', 'application/json');
      if (effectiveToken) {
        xhr.setRequestHeader('Authorization', effectiveToken.startsWith('Bearer ') ? effectiveToken : `Bearer ${effectiveToken}`);
        xhr.setRequestHeader('token', effectiveToken);
      }

      xhr.upload.onprogress = (e) => {
        if (e.lengthComputable && e.total > 0) {
          const pct = Math.min(100, Math.round((e.loaded / e.total) * 100));
          onProgress(pct, e.loaded, e.total);
        }
      };

      xhr.onload = () => {
        let parsed: any = null;
        try {
          parsed = JSON.parse(xhr.responseText || '{}');
        } catch (e) {
          parsed = null;
        }
        if (xhr.status >= 200 && xhr.status < 300 && parsed && parsed.status) {
          resolve({
            status: true,
            files: normalizeBom3MediaList(parsed.files),
            message: parsed.message || 'Uploaded successfully.',
          });
        } else if (parsed && parsed.message) {
          resolve({ status: false, message: String(parsed.message) });
        } else {
          resolve({ status: false, message: `Upload failed (HTTP ${xhr.status}).`, networkError: xhr.status === 0 || xhr.status === 404 });
        }
      };

      xhr.onerror = () => {
        resolve({ status: false, message: 'Network error while uploading rejection media.', networkError: true });
      };

      xhr.send(buildFormData());
    });

  const urls = isMobileApkEnvironment()
    ? [BOM3_UPLOAD_REJECT_DIRECT, BOM3_UPLOAD_REJECT_PROXY]
    : [BOM3_UPLOAD_REJECT_PROXY, BOM3_UPLOAD_REJECT_DIRECT];

  return (async () => {
    for (let i = 0; i < urls.length; i++) {
      const res = await sendViaUrl(urls[i]);
      if (res.status || !res.networkError || i === urls.length - 1) {
        return { status: res.status, files: res.files, message: res.message };
      }
    }
    return { status: false, message: 'Upload failed.' };
  })();
}

export async function submitBOM3FactoryVerify(
  token: string,
  params: {
    clientId: number;
    dispatchId: number;
    actionType: 'accept' | 'reject';
    remark?: string;
    rejectMedia?: BOM3MediaFile[];
  }
): Promise<{ status: boolean; new_status?: string; message: string }> {
  const res = await postBom3Json<{ status: boolean; new_status?: string; message?: string }>(
    BOM3_FACTORY_VERIFY_DIRECT,
    BOM3_FACTORY_VERIFY_PROXY,
    token,
    {
      client_id: params.clientId,
      dispatch_id: params.dispatchId,
      action_type: params.actionType,
      factory_remark: params.remark || '',
      factory_reject_media: params.rejectMedia ? JSON.stringify(params.rejectMedia) : '[]',
    }
  );
  return {
    status: Boolean(res?.status),
    new_status: res?.new_status,
    message: res?.message || (res?.status ? 'Updated successfully.' : 'Failed to update factory verification.'),
  };
}

export async function submitBOM3FieldDispatch(
  token: string,
  params: {
    clientId: number;
    dispatchId: number;
    fieldRemark: string;
    photos: File[] | FileList;
  }
): Promise<{ status: boolean; message: string }> {
  const { token: effectiveToken, userId } = getEffectiveTokenAndUserId(token);
  const fileArray = Array.from(params.photos || []);
  if (fileArray.length === 0) {
    return { status: false, message: 'Please attach at least one Field Dispatch check photo or video.' };
  }

  const formData = new FormData();
  formData.append('token', effectiveToken);
  formData.append('user_id', userId);
  formData.append('client_id', String(params.clientId));
  formData.append('dispatch_id', String(params.dispatchId));
  formData.append('field_remark', params.fieldRemark || '');
  fileArray.forEach((f) => formData.append('field_photos[]', f));

  const headers: Record<string, string> = { 'Accept': 'application/json' };
  if (effectiveToken) {
    headers['Authorization'] = effectiveToken.startsWith('Bearer ') ? effectiveToken : `Bearer ${effectiveToken}`;
    headers['token'] = effectiveToken;
  }

  const urls = isMobileApkEnvironment()
    ? [BOM3_FIELD_DISPATCH_DIRECT, BOM3_FIELD_DISPATCH_PROXY]
    : [BOM3_FIELD_DISPATCH_PROXY, BOM3_FIELD_DISPATCH_DIRECT];

  for (const url of urls) {
    try {
      const res = await fetch(url, { method: 'POST', headers, body: formData });
      const data = await safeParseJson<{ status: boolean; message?: string }>(res);
      if (data && typeof data.status !== 'undefined') {
        return {
          status: Boolean(data.status),
          message: data.message || (data.status ? 'Field Dispatch submitted.' : 'Submission failed.'),
        };
      }
    } catch (e) {
      console.warn(`Field dispatch upload failed (${url}):`, e);
    }
  }
  return { status: false, message: 'Failed to submit Field Dispatch check.' };
}

export async function submitBOM3MarkReceived(
  token: string,
  params: { clientId: number; dispatchId: number; receivedRemark?: string }
): Promise<{ status: boolean; message: string }> {
  const res = await postBom3Json<{ status: boolean; message?: string }>(
    BOM3_MARK_RECEIVED_DIRECT,
    BOM3_MARK_RECEIVED_PROXY,
    token,
    {
      client_id: params.clientId,
      dispatch_id: params.dispatchId,
      received_remark: params.receivedRemark || '',
    }
  );
  return {
    status: Boolean(res?.status),
    message: res?.message || (res?.status ? 'Material marked Received.' : 'Failed to mark Received.'),
  };
}

export async function submitBOM3ReportPendency(
  token: string,
  params: {
    clientId: number;
    dispatchId: number;
    receivedRemark?: string;
    items: Array<{ item_name: string; qty: string; remark?: string }>;
  }
): Promise<{ status: boolean; count?: number; message: string }> {
  const res = await postBom3Json<{ status: boolean; count?: number; message?: string }>(
    BOM3_REPORT_PENDENCY_DIRECT,
    BOM3_REPORT_PENDENCY_PROXY,
    token,
    {
      client_id: params.clientId,
      dispatch_id: params.dispatchId,
      received_remark: params.receivedRemark || '',
      items: params.items,
    }
  );
  return {
    status: Boolean(res?.status),
    count: res?.count,
    message: res?.message || (res?.status ? 'Short Material Request submitted.' : 'Failed to submit Short Material Request.'),
  };
}

export async function resolveBOM3PendencyItem(
  token: string,
  pendencyId: number
): Promise<{ status: boolean; remaining_pending?: number; message: string }> {
  const res = await postBom3Json<{ status: boolean; remaining_pending?: number; message?: string }>(
    BOM3_RESOLVE_PENDENCY_DIRECT,
    BOM3_RESOLVE_PENDENCY_PROXY,
    token,
    { pendency_id: pendencyId }
  );
  return {
    status: Boolean(res?.status),
    remaining_pending: res?.remaining_pending,
    message: res?.message || (res?.status ? 'Marked as Resolved.' : 'Failed to resolve item.'),
  };
}

const MOM_CHECKLIST_DIRECT = 'https://crm.hcinterior.in/mobileapi/Client/mom_checklist';
const MOM_CHECKLIST_PROXY = '/crm-api/mobileapi/Client/mom_checklist';

const CIVIL_DRAWING_LIST_DIRECT = 'https://crm.hcinterior.in/mobileapi/Client/civil_drawing_list';
const CIVIL_DRAWING_LIST_PROXY = '/crm-api/mobileapi/Client/civil_drawing_list';

export async function fetchMomChecklistList(
  token: string,
  clientId?: number | string
): Promise<{ status: boolean; message?: string; items: MOMItem[] }> {
  const payloadObj: Record<string, any> = { page: 1, limit: 100 };
  if (clientId !== undefined && clientId !== null && String(clientId).trim() !== '') {
    const numId = typeof clientId === 'number' ? clientId : parseInt(String(clientId).replace(/\D/g, ''), 10);
    if (!isNaN(numId) && numId > 0) payloadObj.client_id = numId;
  }

  const res = await fetchCrmEndpoint<{ status: boolean; message?: string; data?: any[] }>(
    MOM_CHECKLIST_DIRECT,
    MOM_CHECKLIST_PROXY,
    token,
    payloadObj
  );

  if (!res || !res.status || !Array.isArray(res.data)) {
    return { status: Boolean(res?.status), message: res?.message, items: [] };
  }

  const items: MOMItem[] = res.data.map((raw: any) => {
    let files: Array<{ fileName: string; url: string; is_image?: number; size?: any }> = Array.isArray(raw.files) ? raw.files : [];
    if (files.length === 0 && raw.upload_file) {
      try {
        const parsed = typeof raw.upload_file === 'string' ? JSON.parse(raw.upload_file) : raw.upload_file;
        if (Array.isArray(parsed)) {
          files = parsed
            .filter((f: any) => f && (f.url || f.path))
            .map((f: any) => ({
              fileName: String(f.fileName || (f.path ? String(f.path).split('/').pop() : 'File')),
              url: f.url || `https://crm.hcinterior.in/${String(f.path).replace(/^\/+/, '')}`,
              is_image: f.is_image ? 1 : 0,
              size: f.size,
            }));
        }
      } catch { }
    }
    const thumb = files.find((f) => Number(f.is_image) === 1)?.url || '';
    const firstUrl = files[0]?.url || (Array.isArray(raw.file_urls) ? raw.file_urls[0] : '') || '#';

    return {
      id: String(raw.id || Math.random()),
      client_id: raw.client_id ? Number(raw.client_id) : undefined,
      clientId: raw.client_sr_id || (raw.client_id ? `HC${raw.client_id}` : undefined),
      clientName: raw.client_name || '-',
      clientSrId: raw.client_sr_id || '-',
      fileName: raw.file_name || 'Mom/CheckList',
      fileUrl: firstUrl,
      status: raw.status || 'Pending',
      date: raw.created_date || '',
      thumbnailUrl: thumb || undefined,
      files,
      file_urls: files.map((f) => f.url),
    };
  });

  return { status: true, message: res.message, items };
}

export async function fetchCivilDrawingList(
  token: string,
  clientId?: number | string
): Promise<{ status: boolean; message?: string; canEdit?: boolean; items: CivilDrawing[] }> {
  const payloadObj: Record<string, any> = { page: 1, limit: 100 };
  if (clientId !== undefined && clientId !== null && String(clientId).trim() !== '') {
    const numId = typeof clientId === 'number' ? clientId : parseInt(String(clientId).replace(/\D/g, ''), 10);
    if (!isNaN(numId) && numId > 0) payloadObj.client_id = numId;
  }

  const res = await fetchCrmEndpoint<{ status: boolean; message?: string; can_edit?: boolean; data?: any[] }>(
    CIVIL_DRAWING_LIST_DIRECT,
    CIVIL_DRAWING_LIST_PROXY,
    token,
    payloadObj
  );

  if (!res || !res.status || !Array.isArray(res.data)) {
    return { status: Boolean(res?.status), message: res?.message, canEdit: Boolean(res?.can_edit), items: [] };
  }

  const items: CivilDrawing[] = res.data.map((raw: any) => {
    const files: Array<{ fileName: string; url: string; is_image?: number; size?: any }> = Array.isArray(raw.files) ? raw.files : [];
    const firstUrl = files[0]?.url || (Array.isArray(raw.file_urls) ? raw.file_urls[0] : '') || raw.upload_url || '';

    return {
      id: `${raw.source || 'pre_kt'}-${raw.id || Math.random()}`,
      client_id: raw.client_id ? Number(raw.client_id) : undefined,
      clientId: raw.client_sr_id || (raw.client_id ? `HC${raw.client_id}` : undefined),
      clientName: raw.client_name || '-',
      clientSrId: raw.client_sr_id || '-',
      fileName: raw.file_name || 'Civil Drawing',
      fileUrl: firstUrl,
      designType: raw.design_type || 'Civil Design',
      status: raw.status || 'Pending',
      uploadedBy: raw.uploaded_by_name || '-',
      date: raw.created_date || '',
      remark: raw.remark || '',
      uploadUrl: raw.upload_url || '',
      source: raw.source === 'after_kt' ? 'after_kt' : 'pre_kt',
      files,
      file_urls: files.map((f) => f.url),
    };
  });

  return { status: true, message: res.message, canEdit: Boolean(res.can_edit), items };
}

const MOBILE_DASHBOARD_SUMMARY_DIRECT = 'https://crm.hcinterior.in/mobileapi/Client/dashboard_summary';
const MOBILE_DASHBOARD_SUMMARY_PROXY = '/crm-api/mobileapi/Client/dashboard_summary';

export async function fetchMobileDashboardSummary(
  token: string
): Promise<MobileDashboardSummaryData | null> {
  const res = await fetchCrmEndpoint<MobileDashboardSummaryData>(
    MOBILE_DASHBOARD_SUMMARY_DIRECT,
    MOBILE_DASHBOARD_SUMMARY_PROXY,
    token,
    {}
  );
  if (!res || !res.status) {
    return null;
  }
  return res;
}




