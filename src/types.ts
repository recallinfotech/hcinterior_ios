export type PhaseType = 'Phase 1' | 'Phase 2' | 'Phase 3' | 'Phase 4';
export type StatusType = 'Pending' | 'Approved' | 'Draft' | 'In Progress' | 'Accepted' | 'Order Placed' | 'Received' | 'Rejected' | 'Hold';

export interface ClientProject {
  id: string; // e.g., 'HC101806'
  clientIdNum?: number; // e.g., 529 or 520
  name: string; // e.g., 'Shubhra Chauhan'
  date: string; // e.g., '2026-07-28 17:33:05'
  salesManager: string; // e.g., 'Ashish Yadav'
  assignedTeam: {
    designer?: string; // e.g., 'Mansi Goyal, Ayush'
    projectManager?: string; // e.g., 'Abhishek Bhati'
  };
  ktRequest: {
    status: 'Accepted' | 'Pending' | 'Rejected' | 'NA';
    date: string; // e.g. '24 July 2026' or 'NA'
  };
  validationDate: string; // e.g. '25 July 2026'
  phase: PhaseType;
  email?: string;
  mobile?: string;
  address?: string;
  city?: string;
  overallProgress?: number; // % e.g. 38%
  activeSubPhase?: string;
  freezeBOQAmount?: number;
  amountReceived?: number;
}

export interface EscalationComment {
  id: number | string;
  escalation_id: number | string;
  user_id: number | string;
  user_name: string;
  comment: string;
  created_at: string;
}

export interface EscalationItem {
  id: string | number;
  client_id?: number | string;
  client_name?: string;
  client_sr_id?: string;
  client_phone?: string;
  raised_by?: number | string;
  raised_by_name?: string;
  assigned_to?: number | string;
  assigned_to_name?: string;
  remark?: string;
  status: string;
  created_at?: string;
  updated_at?: string | null;
  comments?: EscalationComment[];
  total_comments?: number;

  // Fallbacks / Legacy UI compatibility
  clientId?: string;
  clientName?: string;
  category?: string;
  severity?: string;
  description?: string;
  assignedTo?: string;
  createdAt?: string;
  resolvedAt?: string;
}

export interface DetailSectionItem {
  id: string;
  title: string;
  key: string;
  completed: boolean;
  count?: number;
}

export interface BOQItem {
  quotationNo: string;
  date: string;
  phone: string;
  gTotal: number;
  siteHandling: number;
  toBePaid: number;
  status: 'Draft' | 'Approved' | 'Pending';
}

export interface MOMItem {
  id: string;
  client_id?: number;
  clientId?: string;
  clientName?: string;
  clientSrId?: string;
  fileName: string;
  fileUrl: string;
  status?: string;
  date: string;
  thumbnailUrl?: string;
  files?: Array<{ fileName: string; url: string; is_image?: number; size?: any }>;
  file_urls?: string[];
}

export interface CivilDrawing {
  id: string;
  client_id?: number;
  clientId?: string;
  clientName?: string;
  clientSrId?: string;
  fileName: string;
  fileUrl: string;
  designType: string;
  status: string;
  uploadedBy: string;
  date: string;
  remark?: string;
  uploadUrl?: string;
  source?: 'pre_kt' | 'after_kt';
  files?: Array<{ fileName: string; url: string; is_image?: number; size?: any }>;
  file_urls?: string[];
}

export interface KTRecord {
  requestType: string;
  requestDate: string;
  status: 'Approved' | 'Pending' | 'In Progress';
  ktCheck: 'Done' | 'Pending';
}

export interface Design3DRequest {
  id: string;
  requestType: string;
  requestDate: string;
  status: 'Pending' | 'Approved' | 'Rejected';
  files?: { name: string; url: string; date: string }[];
}

export interface ValidationDrawing {
  id: string;
  fileName: string;
  fileUrl: string;
  designType: string;
  url?: string;
  status: 'Approved' | 'Pending' | 'Reject';
  uploadedBy: string;
  date: string;
  rejectionReason?: string;
}

export interface HandoverItem {
  id: string;
  clientId?: string;
  clientName?: string;
  title: string;
  handoverType: 'Final Site Handover' | 'Interim Handover' | 'Key Handover' | 'Snag List Signoff' | 'Warranty & Manuals' | string;
  fileName: string;
  fileUrl: string;
  fileSize?: string;
  fileType?: string;
  handoverDate: string;
  handoverBy: string;
  handoverTo?: string;
  status: 'Completed' | 'Pending Sign-off' | 'Draft' | 'Approved';
  remarks?: string;
  createdAt: string;
}

export interface BOMRecord {
  id: string;
  clientId?: string;
  client_id?: number;
  clientName?: string;
  client_sr_id?: string;
  fileName: string;
  category: string;
  type: string;
  fileUrl: string;
  imageUrl?: string;
  date: string;
  status: 'Accepted' | 'Pending' | 'Rejected' | string;
  parentId?: string;
  children?: BOMRecord[];
  remark?: string;
  upload_file?: string[];
  vendor?: string;
  design_type?: string;
}

export interface PurchaseRequestItem {
  id: string;
  fileName: string;
  bomName: string;
  vendorName: string;
  vendorImage?: string;
  fileUrl: string;
  date: string;
  status: 'Order Placed' | 'Pending' | 'Delivered' | 'Received';
  isOnSite?: boolean;
}

export interface DispatchQueryComment {
  id: number | string;
  query_id: number | string;
  comment_text: string;
  action_type?: string;
  media?: BOM3MediaFile[];
  created_by?: number | string;
  comment_by_name?: string;
  created_at?: string;
}

export interface LinkedRedispatchInfo {
  id: number;
  file_name: string;
  status: string;
  field_dispatch_status?: string;
  is_recived?: number;
  recived_date?: string | null;
  created_date?: string | null;
}

export interface DispatchQuery {
  id: number | string;
  query_code?: string;
  dispatch_id?: number | string;
  client_id?: number | string;
  query_type?: string;
  box_no?: string;
  received_size?: string;
  required_size?: string;
  reason_of_requirement?: string;
  remarks: string;
  status?: string;
  resolve_remarks?: string;
  resolve_media?: BOM3MediaFile[];
  resolved_by?: number | string | null;
  resolved_by_name?: string;
  resolved_at?: string | null;
  active_redispatch_id?: number | null;
  linked_redispatch?: LinkedRedispatchInfo | null;
  comments?: DispatchQueryComment[];
  uploaded_by?: number | string;
  uploaded_by_name?: string;
  file_name?: string;
  file_url?: string;
  created_date?: string;
  updated_date?: string;
}

export interface DispatchItem {
  id: string | number;
  client_id?: number | string;
  clientName: string;
  clientId: string;
  client_sr_id?: string;
  client_name?: string;
  client_address?: string;
  project_manager?: string;
  itemName: string;
  file_name?: string;
  modular_type?: string;
  parent_query_id?: number | null;
  parent_query_code?: string;
  status: string;
  status_approve_by?: string;
  status_approve_by_name?: string;
  status_approve_date?: string;
  approve_media?: BOM3MediaFile[];
  field_dispatch_status?: string;
  field_dispatch_remark?: string;
  field_dispatch_media?: BOM3MediaFile[];
  field_dispatch_by?: number | string | null;
  field_dispatch_by_name?: string;
  field_dispatch_at?: string | null;
  upload_file?: string[];
  upload_url?: string;
  remark?: string;
  created_date?: string;
  updated_date?: string;
  is_return?: any;
  return_remark?: any;
  is_recived?: any;
  recived_date?: string;
  received_media?: BOM3MediaFile[];
  queries?: DispatchQuery[];
  total_queries?: number;
  imageUrl?: string;
  date?: string;
  requestType?: string;
  dispatchType?: string;
}

export interface LooseFurnitureRecord {
  id: string;
  requestType: string;
  requestDate: string;
  dispatchDate: string;
  status: 'Approved' | 'Pending';
  purchases: {
    fileName: string;
    fileUrl: string;
    url: string;
    date: string;
    status: string;
  }[];
}

export interface PaymentRecord {
  id: string;
  amount: number;
  paymentMode: 'Cash' | 'UPI' | 'Bank Transfer' | 'Cheque';
  paymentDate: string;
  transactionDetail: string;
  status: 'Paid' | 'Pending' | 'Failed';
  date: string;
}

export interface RemarkItem {
  id: string;
  text: string;
  author: string;
  date: string;
  sectionKey?: string;
}

export interface QCDesignItem {
  id: string | number;
  design_id?: number;
  clientName: string;
  clientId: string;
  client_id?: number;
  client_sr_id?: string;
  client_name?: string;
  fileName?: string;
  fileUrl?: string;
  isFinal: 'Yes' | 'No' | number | string;
  is_final?: number | string;
  designType?: string;
  design_type?: string;
  designStyle?: string;
  design_style?: string;
  url?: string;
  status: 'Pending' | 'Reject' | 'Approved' | string;
  uploadedBy?: string;
  uploaded_by?: number | string;
  uploaded_by_name?: string;
  date?: string;
  created_at?: string;
  remark?: string;
  upload_file?: string[];
  upload_url?: string;
}

export interface FinalValidationItem {
  id: string | number;
  design_id?: number;
  clientName: string;
  clientId: string;
  client_id?: number;
  client_sr_id?: string;
  client_name?: string;
  fileName: string;
  fileUrl: string;
  isFinal: 'Yes' | 'No' | string | number;
  is_final?: number | string;
  designType: string;
  design_type?: string;
  designStyle?: string;
  design_style?: string;
  url: string;
  status: 'Approved' | 'Pending' | 'Reject' | string;
  uploadedBy: string;
  uploaded_by_name?: string;
  date: string;
  created_at?: string;
  remark?: string;
  upload_file?: string[];
  upload_url?: string;
}

export interface LooseFurnitureItem {
  id: string | number;
  clientName: string;
  clientId: string;
  client_id?: number;
  client_sr_id?: string;
  client_name?: string;
  fileName: string;
  file_name?: string;
  status: string;
  status_approve_by?: string;
  status_approve_date?: string;
  upload_file?: string[];
  upload_url?: string;
  remark?: string;
  date: string;
  created_date?: string;
  updated_date?: string;
}

export interface ApiBoqItem {
  id: number;
  client_id: number;
  lead_id?: number;
  ref_no: string;
  proposal_date: string;
  phone: string;
  status: string;
  exclusive_product?: boolean;
  can_view_price?: boolean;
  pdf_with_price: string | null;
  pdf_without_price: string | null;
  grand_total: number | null;
  site_handling: number | null;
  total_to_be_paid: number | null;
}

export interface ApiBoqListResponse {
  status: boolean;
  message: string;
  client?: {
    client_id: number;
    client_sr_id: string;
    client_name: string;
    email: string | null;
    mobile: string | null;
    lead_id: number;
  };
  permissions?: {
    can_view_price: boolean;
    can_view_without_price_pdf: boolean;
  };
  page?: number;
  limit?: number;
  total?: number;
  total_pages?: number;
  has_next_page?: boolean;
  has_previous_page?: boolean;
  latest_boq?: ApiBoqItem | null;
  old_boq?: ApiBoqItem[];
}

export interface ApiExecutionTask {
  id: number;
  client_id: number;
  task_name: string;
  start_date: string | null;
  end_date: string | null;
  duration: number;
  is_validation: boolean;
}

export interface ApiExecutionTimelineResponse {
  status: boolean;
  message: string;
  client?: {
    client_id: number;
    client_sr_id: string;
    client_name: string;
    email?: string | null;
    mobile?: string | null;
  };
  permissions?: {
    can_view: boolean;
    can_edit: boolean;
  };
  total?: number;
  data?: ApiExecutionTask[];
}

export interface ApiUpdateTimelineTaskPayload {
  id: number;
  start_date: string;
  end_date: string;
}

export interface ApiUpdateTimelineResponse {
  status: boolean;
  message: string;
  client?: {
    client_id: number;
    client_sr_id: string;
    client_name: string;
  };
  total_updated?: number;
  total_errors?: number;
  updated_tasks?: {
    id: number;
    task_name: string;
    start_date: string;
    end_date: string;
    duration: number;
  }[];
  errors?: any[];
}


export interface OnSitePurchaseItem {
  id: string | number;
  clientName: string;
  clientId: string;
  client_id?: number;
  client_sr_id?: string;
  client_name?: string;
  fileName: string;
  fileUrl: string;
  status: 'Recieved' | 'Pending' | 'Approved' | string;
  date: string;
  created_date?: string;
  updated_date?: string;
  status_approve_date?: string;
  status_approve_by?: string;
  remark?: string;
  uploaded_by?: string;
  upload_file?: string[];
  upload_url?: string;
  brand?: string;
  message?: string;
  site_message?: string;
}

export interface OnSitePurchaseFormRow {
  id: string;
  item_category: string;
  item: string;
  qty: string | number;
  unit: string;
  brand: string;
  remarks: string;
}

export interface OnSitePurchaseLineItem {
  id: number;
  purchase_id: number;
  item_category: string;
  item: string;
  qty: string | number;
  unit: string;
  brand?: string;
  remarks?: string;
  status?: 'Pending' | 'Send' | 'Recieved' | 'Reject' | string;
  is_ordered?: number; // 1 for Ordered/Sent, 0 for Pending
  approver_name?: string;
  status_approve_date?: string;
  approve_date?: string;
  approval_remarks?: string;
}

export interface OnSitePurchasePhoto {
  fileName: string;
  path?: string;
  is_image?: boolean;
  file_url: string;
}

export interface OnSitePurchaseRequestItem {
  id: number;
  client_id: number;
  client_name?: string;
  client_sr_id?: string;
  purchase_no: string;
  request_status: 'Pending' | 'Accepted' | 'Rejected' | 'Completed' | 'Partial' | string;
  delivery_status?: 'Partial Recived at site' | 'Complete Recvied at site' | 'Partial' | 'Completed' | string;
  status?: string;
  remark?: string;
  uploaded_by?: number | string;
  creator_name?: string;
  created_date?: string;
  items_count: number;
  items: OnSitePurchaseLineItem[];
  photos_count: number;
  photos: OnSitePurchasePhoto[];
  pdf_url?: string;
  pdf_download?: string;
}

export interface PurchaseItemCategory {
  id: string | number;
  category_name: string;
  status?: string;
  createdate?: string;
}

export interface PurchaseItemBrand {
  id: string | number;
  purchase_item_category_id?: string | number;
  brand_name: string;
  status?: string;
  createdate?: string;
}

export interface PurchaseItemCategoryResponse {
  status: boolean;
  message: string;
  data: PurchaseItemCategory[];
}

export interface PurchaseItemBrandResponse {
  status: boolean;
  message: string;
  category_id?: number | string;
  data: PurchaseItemBrand[];
}

export interface BoqItemForJobOrder {
  proposal_item_id: number;
  item_id: number | null;
  item_name: string;
  location_name: string;
  floor_id?: number | null;
  description: string;
  jo_description?: string;
  unit_type: string;
  boq_qty: number;
  ordered_qty: number;
  remaining_qty: number;
  is_fully_ordered: boolean;
  rate: number;
  total_amount: number;
  image_url?: string;
  product_type?: string;
}

export interface LatestBoqForJobOrderResponse {
  status: boolean;
  message: string;
  client?: {
    client_id: number;
    client_sr_id: string;
    client_name: string;
    mobile?: string;
  };
  proposal?: {
    id: number;
    ref_no: string;
    proposal_date: string;
    grand_total: number;
  };
  next_job_order_no?: string;
  total_items_count?: number;
  items?: BoqItemForJobOrder[];
}

export interface AppJobOrderItem {
  job_order_item_id: number;
  job_order_id: number;
  proposal_id: number;
  proposal_item_id: number;
  location_name?: string;
  item_name: string;
  description?: string;
  jo_description?: string;
  unit_type: string;
  boq_qty: number;
  qty: number;
  rate: number;
  total_amount: number;
}

export interface AppJobOrder {
  job_order_id: number;
  job_order_no: string;
  proposal_id: number;
  proposal_ref_no: string;
  client_id?: number;
  client_sr_id?: string;
  client_name?: string;
  client_phone?: string;
  vendor_id: number;
  vendor_name: string;
  vendor_phone?: string;
  order_title: string;
  order_date: string;
  delivery_date?: string | null;
  total_items: number;
  total_amount: number;
  status: string;
  notes?: string;
  invoices_count?: number;
  items?: AppJobOrderItem[];
}

export interface JobOrderVendorOption {
  id: number;
  name: string;
  phone?: string;
}

export interface JobOrderClientOption {
  id: number;
  client_sr_id: string;
  name: string;
}

export interface JobOrderKpi {
  total_orders: number;
  total_amount: number;
  pending_orders: number;
  completed_orders: number;
  cancelled_orders: number;
  distinct_vendors: number;
}

export interface ClientJobOrdersResponse {
  status: boolean;
  total?: number;
  kpi?: JobOrderKpi;
  vendors?: JobOrderVendorOption[];
  clients?: JobOrderClientOption[];
  data: AppJobOrder[];
  message?: string;
}

export interface CreateJobOrderResponse {
  status: boolean;
  message: string;
  job_order_id?: number;
  job_order_no?: string;
  total_items?: number;
  total_amount?: number;
}

export interface BOM3MediaFile {
  fileName: string;
  savedName?: string;
  path: string;
  url: string;
  ext?: string;
  size?: number;
  is_image?: boolean;
  is_video?: boolean;
}

export interface BOM3Permissions {
  is_admin: boolean;
  step1_upload: boolean;
  step2_factory_verify: boolean;
  step3_field_dispatch: boolean;
  step4_short_material: boolean;
  step5_short_material_list: boolean;
  step6_query?: boolean;
  step7_resolve_query?: boolean;
  can_resolve_short_material: boolean;
  has_any_mobile_step: boolean;
}

export interface BOM3LinkedRedispatchInfo {
  id: number;
  file_name: string;
  no_of_box?: string;
  status: string;
  factory_verified_at?: string | null;
  field_dispatched_at?: string | null;
  received_at?: string | null;
  created_at?: string | null;
}

export interface BOM3DispatchQuery {
  id: number;
  query_code?: string;
  bom3_dispatch_id: number;
  client_id: number;
  client_sr_id?: string;
  client_name?: string;
  client_address?: string;
  project_manager?: string;
  dispatch_file_name?: string;
  dispatch_no_of_box?: string;
  dispatch_status?: string;
  query_type?: string;
  box_no?: string;
  received_size?: string;
  required_size?: string;
  reason_of_requirement?: string;
  remarks: string;
  status?: string;
  resolve_remarks?: string;
  resolve_media?: BOM3MediaFile[];
  resolved_by?: number | null;
  resolved_by_name?: string;
  resolved_at?: string | null;
  active_redispatch_id?: number | null;
  linked_redispatch?: BOM3LinkedRedispatchInfo | null;
  comments?: DispatchQueryComment[];
  uploaded_by?: number | null;
  uploaded_by_name?: string;
  file_name?: string;
  file_url?: string | null;
  created_date?: string;
  updated_date?: string;
}

export interface DispatchItemPermissions {
  is_admin: boolean;
  step1_photos: boolean;
  step2_approve: boolean;
  step3_field_check: boolean;
  step4_status: boolean;
  step5_query: boolean;
  step6_resolve_query?: boolean;
  has_any_mobile_step: boolean;
}

export interface MobileTabPermissions {
  is_admin: boolean;
  boq: boolean;
  job_order: boolean;
  escalation: boolean;
  dispatch: boolean;
  bom3_dispatch: boolean;
  bom: boolean;
  loose_furniture: boolean;
  qc_design: boolean;
  final_validation: boolean;
  onsite_purchase: boolean;
  execution_timeline: boolean;
  handover: boolean;
  mom?: boolean;
  mom_edit?: boolean;
  civil_drawing?: boolean;
  civil_drawing_edit?: boolean;
  kt?: boolean;
  design_3d?: boolean;
  purchase_request?: boolean;
  payment_section?: boolean;
}

export interface BOM3ClientOption {
  client_id: number;
  client_sr_id: string;
  name: string;
  city?: string;
  region?: string;
  client_address?: string;
  project_manager?: string;
  dispatch_count?: number;
}

export interface BOM3DispatchRecord {
  id: number;
  client_id: number;
  client_sr_id: string;
  client_name: string;
  client_city?: string;
  client_region?: string;
  client_address?: string;
  project_manager?: string;
  bom_id?: number | null;
  parent_query_id?: number | null;
  parent_query_code?: string;
  bom_file_name?: string | null;
  bom_type?: string | null;
  file_name: string;
  pdf_file?: string | null;
  pdf_file_url?: string | null;
  pdf_file_ext?: string | null;
  pdf_is_image?: boolean;
  no_of_box: string;
  box_photos: BOM3MediaFile[];
  status: string;
  raw_status?: string;
  uploaded_by?: number | null;
  uploaded_by_name?: string | null;
  created_at?: string | null;
  updated_at?: string | null;
  factory_verified_by?: number | null;
  factory_verified_by_name?: string | null;
  factory_verified_at?: string | null;
  factory_remark?: string | null;
  factory_reject_media: BOM3MediaFile[];
  field_dispatched_by?: number | null;
  field_dispatched_by_name?: string | null;
  field_dispatched_at?: string | null;
  field_remark?: string | null;
  field_photos: BOM3MediaFile[];
  received_by?: number | null;
  received_by_name?: string | null;
  received_at?: string | null;
  received_remark?: string | null;
  pending_short_count: number;
  total_short_count: number;
  queries?: BOM3DispatchQuery[];
  total_queries?: number;
}

export interface BOM3PendencyItem {
  id: number;
  bom3_dispatch_id: number;
  client_id: number;
  client_sr_id: string;
  client_name: string;
  client_address?: string;
  project_manager?: string;
  dispatch_file_name: string;
  dispatch_no_of_box?: string;
  dispatch_status: string;
  item_name: string;
  qty: string;
  remark?: string | null;
  status: string;
  reported_by?: number | null;
  reported_by_name?: string | null;
  reported_at?: string | null;
  resolved_by?: number | null;
  resolved_by_name?: string | null;
  resolved_at?: string | null;
}

export interface BOM3DispatchSummary {
  total_dispatches: number;
  pending_verify: number;
  factory_dispatched: number;
  field_dispatched: number;
  received: number;
  rejected: number;
  short_material_open: number;
  short_material_total: number;
  queries_open?: number;
  queries_total?: number;
}

export interface BOM3DispatchDataResponse {
  status: boolean;
  message?: string;
  permissions?: BOM3Permissions;
  clients?: BOM3ClientOption[];
  dispatches?: BOM3DispatchRecord[];
  pendency_list?: BOM3PendencyItem[];
  queries_list?: BOM3DispatchQuery[];
  summary?: BOM3DispatchSummary;
}

export interface MobileDashboardRecentOnSitePurchase {
  id: number;
  purchase_no: string;
  client_id: number;
  client_sr_id: string;
  client_name: string;
  request_status: string;
  status: string;
  items_count: number;
  created_date: string;
}

export interface MobileDashboardRecentBom3 {
  id: number;
  client_id: number;
  client_sr_id: string;
  client_name: string;
  file_name: string;
  no_of_box: string;
  status: string;
  created_at: string;
}

export interface MobileDashboardSummaryData {
  status: boolean;
  message?: string;
  user_id?: number;
  scope_label?: string;
  permissions: {
    can_view_clients: boolean;
    can_view_queries: boolean;
    can_view_onsite_purchase: boolean;
    can_view_modular_dispatch: boolean;
    can_view_bom3_dispatch: boolean;
  };
  total_clients: number;
  queries: {
    total: number;
    pending: number;
    resolved: number;
    modular_total: number;
    modular_pending: number;
    modular_resolved: number;
    bom3_total: number;
    bom3_pending: number;
    bom3_resolved: number;
  };
  on_site_purchase: {
    total: number;
    accepted: number;
    pending: number;
    rejected: number;
    items_total: number;
    items_pending: number;
    items_ordered: number;
    items_received: number;
    items_rejected: number;
    recent: MobileDashboardRecentOnSitePurchase[];
  };
  modular_dispatch: {
    total: number;
    pending: number;
    accepted: number;
    field_dispatched: number;
    received: number;
    rejected: number;
  };
  bom3_dispatch: {
    total: number;
    pending: number;
    factory_dispatched: number;
    field_dispatched: number;
    received: number;
    short_material: number;
    rejected: number;
    recent: MobileDashboardRecentBom3[];
  };
}



