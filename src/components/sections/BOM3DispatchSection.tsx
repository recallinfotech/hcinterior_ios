import React, { useEffect, useId, useMemo, useRef, useState } from 'react';
import {
  AlertCircle,
  AlertTriangle,
  CheckCircle2,
  ChevronDown,
  ClipboardList,
  ExternalLink,
  FileCheck2,
  FileText,
  Filter,
  Image as ImageIcon,
  Layers,
  Lock,
  MapPin,
  MessageSquare,
  Package,
  Pencil,
  Plus,
  RefreshCw,
  RotateCcw,
  Save,
  Search,
  ShieldCheck,
  Trash2,
  Truck,
  Upload,
  User,
  Video,
  X,
  XCircle,
} from 'lucide-react';
import {
  BOM3ClientOption,
  BOM3DispatchDataResponse,
  BOM3DispatchQuery,
  BOM3DispatchRecord,
  BOM3DispatchSummary,
  BOM3MediaFile,
  BOM3PendencyItem,
  BOM3Permissions,
} from '../../types';
import {
  addBOM3QueryComment,
  createBOM3QueryRedispatch,
  fetchBOM3DispatchData,
  resolveBOM3PendencyItem,
  submitBOM3FactoryVerify,
  submitBOM3FieldDispatch,
  submitBOM3MarkReceived,
  submitBOM3QueriesBatch,
  submitBOM3Query,
  submitBOM3QueryResolve,
  submitBOM3ReportPendency,
  uploadBOM3QueryMediaWithProgress,
  uploadBOM3QueryResolveMediaWithProgress,
  uploadBOM3RejectMediaWithProgress,
  uploadBOM3StepMediaWithProgress,
} from '../../services/clientApi';

interface BOM3DispatchSectionProps {
  clientId: number | string;
  clientName?: string;
  authToken?: string;
  userPermissions?: BOM3Permissions | null;
  onPermissionsSync?: (perms: BOM3Permissions) => void;
  onShowToast?: (message: string) => void;
}

type StepTabId = 'step2' | 'step3' | 'step4' | 'step5' | 'step6' | 'step7';

const BOM3_QUERY_TYPES = [
  'Size Issue — Cut list Error',
  'Validation Error / Additional Requirement',
  'Material missing / damaged',
  'Scratch Issue',
] as const;

function getBom3FileKind(fileNameOrUrl?: string | null): 'video' | 'pdf' | 'image' {
  const s = (fileNameOrUrl || '').split('?')[0].toLowerCase();
  if (/\.(mp4|mov|webm|avi|mkv|m4v|3gp)$/i.test(s)) return 'video';
  if (/\.pdf$/i.test(s)) return 'pdf';
  return 'image';
}

interface NativeModalDialogProps {
  open: boolean;
  onClose: () => void;
  titleId: string;
  allowBackdropDismiss?: boolean;
  maxWidthClass?: string;
  children: React.ReactNode;
}

const NativeModalDialog: React.FC<NativeModalDialogProps> = ({
  open,
  onClose,
  titleId,
  allowBackdropDismiss = false,
  maxWidthClass = 'max-w-lg',
  children,
}) => {
  const dialogRef = useRef<HTMLDialogElement | null>(null);

  useEffect(() => {
    const dialog = dialogRef.current;
    if (!dialog) return;

    if (open && !dialog.open) {
      try {
        dialog.showModal();
      } catch {
        // Fallback if already open or detached
      }
    } else if (!open && dialog.open) {
      dialog.close();
    }
  }, [open]);

  useEffect(() => {
    const dialog = dialogRef.current;
    if (!dialog) return;

    const handleCancel = (e: Event) => {
      e.preventDefault();
      onClose();
    };

    const handleBackdropClick = (e: MouseEvent) => {
      if (!allowBackdropDismiss || 'closedBy' in HTMLDialogElement.prototype) return;
      if (e.target !== dialog) return;
      const rect = dialog.getBoundingClientRect();
      const inside =
        rect.top <= e.clientY &&
        e.clientY <= rect.top + rect.height &&
        rect.left <= e.clientX &&
        e.clientX <= rect.left + rect.width;
      if (!inside) {
        onClose();
      }
    };

    dialog.addEventListener('cancel', handleCancel);
    dialog.addEventListener('click', handleBackdropClick);
    return () => {
      dialog.removeEventListener('cancel', handleCancel);
      dialog.removeEventListener('click', handleBackdropClick);
    };
  }, [allowBackdropDismiss, onClose]);

  if (!open) return null;

  return (
    <dialog
      ref={dialogRef}
      aria-labelledby={titleId}
      {...({ closedby: allowBackdropDismiss ? 'any' : 'closerequest' } as any)}
      className={`m-auto w-[94vw] ${maxWidthClass} rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-2xl open:flex open:flex-col max-h-[88vh] overflow-hidden`}
    >
      {children}
    </dialog>
  );
};

function getStatusBadgeStyle(status: string): string {
  switch (status) {
    case 'Pending':
      return 'bg-amber-50 text-amber-700 border-amber-200';
    case 'Factory Dispatched':
      return 'bg-blue-50 text-blue-700 border-blue-200';
    case 'Field Dispatched':
      return 'bg-indigo-50 text-indigo-700 border-indigo-200';
    case 'Received':
      return 'bg-emerald-50 text-emerald-700 border-emerald-200';
    case 'Short Material Request':
    case 'Pendency Reported':
      return 'bg-rose-50 text-rose-700 border-rose-200';
    case 'Rejected':
      return 'bg-red-100 text-red-800 border-red-300';
    case 'Re-Dispatch Required':
      return 'bg-purple-100 text-purple-800 border-purple-300';
    case 'Re-Dispatch Received':
      return 'bg-sky-100 text-sky-800 border-sky-300';
    case 'Resolved':
      return 'bg-emerald-50 text-emerald-700 border-emerald-200';
    default:
      return 'bg-slate-100 text-slate-700 border-slate-200';
  }
}

function formatBytesToMb(bytes: number): string {
  return (bytes / (1024 * 1024)).toFixed(2);
}

export const BOM3DispatchSection: React.FC<BOM3DispatchSectionProps> = ({
  clientId,
  clientName,
  authToken = '',
  userPermissions,
  onPermissionsSync,
  onShowToast,
}) => {
  const numericClientId = useMemo(() => {
    const n = Number(clientId);
    return Number.isFinite(n) && n > 0 ? n : 0;
  }, [clientId]);

  const [scopeMode, setScopeMode] = useState<'client' | 'all'>(numericClientId > 0 ? 'client' : 'all');
  const [selectedClientFilter, setSelectedClientFilter] = useState<string>('all');
  const [searchQuery, setSearchQuery] = useState<string>('');
  const [debouncedSearch, setDebouncedSearch] = useState<string>('');

  const [loading, setLoading] = useState<boolean>(true);
  const [errorMsg, setErrorMsg] = useState<string>('');
  const [submitting, setSubmitting] = useState<boolean>(false);

  const [perms, setPerms] = useState<BOM3Permissions | null>(userPermissions || null);
  const [clients, setClients] = useState<BOM3ClientOption[]>([]);
  const [dispatches, setDispatches] = useState<BOM3DispatchRecord[]>([]);
  const [pendencyList, setPendencyList] = useState<BOM3PendencyItem[]>([]);
  const [queriesList, setQueriesList] = useState<BOM3DispatchQuery[]>([]);
  const [summary, setSummary] = useState<BOM3DispatchSummary>({
    total_dispatches: 0,
    pending_verify: 0,
    factory_dispatched: 0,
    field_dispatched: 0,
    received: 0,
    rejected: 0,
    short_material_open: 0,
    short_material_total: 0,
    queries_open: 0,
    queries_total: 0,
  });

  // Compute permitted workflow tabs (Step 1 upload intentionally skipped on mobile)
  const availableSteps = useMemo(() => {
    if (!perms) return [] as Array<{ id: StepTabId; label: string; shortLabel: string }>;
    const list: Array<{ id: StepTabId; label: string; shortLabel: string }> = [];
    if (perms.is_admin || perms.step2_factory_verify) {
      list.push({ id: 'step2', label: 'Step 2: Factory Verify', shortLabel: 'Factory Verify' });
    }
    if (perms.is_admin || perms.step3_field_dispatch) {
      list.push({ id: 'step3', label: 'Step 3: Field Dispatch', shortLabel: 'Field Dispatch' });
    }
    if (perms.is_admin || perms.step4_short_material) {
      list.push({ id: 'step4', label: 'Step 4: Receive / Short Material', shortLabel: 'Site Receive' });
    }
    if (perms.is_admin || perms.step5_short_material_list) {
      list.push({ id: 'step5', label: 'Step 5: Short Material List', shortLabel: 'Short Items' });
    }
    if (perms.is_admin || perms.step6_query) {
      list.push({ id: 'step6', label: 'Step 6: Raise Query', shortLabel: 'Raise Query' });
    }
    if (perms.is_admin || perms.step7_resolve_query) {
      list.push({ id: 'step7', label: 'Step 7: Resolve Query', shortLabel: 'Resolve Query' });
    }
    return list;
  }, [perms]);

  const [activeStep, setActiveStep] = useState<StepTabId>('step2');
  const [step5Filter, setStep5Filter] = useState<'all' | 'Pending' | 'Resolved'>('all');
  const [step7Filter, setStep7Filter] = useState<'all' | 'Pending' | 'Re-Dispatch Required' | 'Re-Dispatch Received' | 'Resolved'>('all');

  // Collapsible card state (all collapsed by default for fast mobile scanning)
  const [expandedDispatchIds, setExpandedDispatchIds] = useState<Set<number>>(new Set());
  const [expandedPendencyIds, setExpandedPendencyIds] = useState<Set<number>>(new Set());
  const [expandedResolveQueryIds, setExpandedResolveQueryIds] = useState<Set<number>>(new Set());

  const toggleDispatchExpand = (id: number) => {
    setExpandedDispatchIds((prev) => {
      const next = new Set(prev);
      if (next.has(id)) next.delete(id);
      else next.add(id);
      return next;
    });
  };

  const togglePendencyExpand = (id: number) => {
    setExpandedPendencyIds((prev) => {
      const next = new Set(prev);
      if (next.has(id)) next.delete(id);
      else next.add(id);
      return next;
    });
  };

  const toggleResolveQueryExpand = (id: number) => {
    setExpandedResolveQueryIds((prev) => {
      const next = new Set(prev);
      if (next.has(id)) next.delete(id);
      else next.add(id);
      return next;
    });
  };

  // Preview Modal
  const previewTitleId = useId();
  const [previewMedia, setPreviewMedia] = useState<{
    title: string;
    url: string;
    type: 'image' | 'video' | 'pdf';
  } | null>(null);

  // Step 2A: Factory Accept Confirm Modal
  const acceptTitleId = useId();
  const [acceptTarget, setAcceptTarget] = useState<BOM3DispatchRecord | null>(null);
  const [acceptRemark, setAcceptRemark] = useState<string>('');

  // Step 2B: Factory Reject Modal (with real progress bar upload gate)
  const rejectTitleId = useId();
  const [rejectTarget, setRejectTarget] = useState<BOM3DispatchRecord | null>(null);
  const [rejectRemark, setRejectRemark] = useState<string>('');
  const [rejectUploading, setRejectUploading] = useState<boolean>(false);
  const [rejectProgress, setRejectProgress] = useState<number>(0);
  const [rejectProgressMeta, setRejectProgressMeta] = useState<string>('');
  const [rejectUploadError, setRejectUploadError] = useState<string>('');
  const [rejectUploadedMedia, setRejectUploadedMedia] = useState<BOM3MediaFile[]>([]);

  // Step 3: Field Dispatch Modal
  const fieldTitleId = useId();
  const [fieldTarget, setFieldTarget] = useState<BOM3DispatchRecord | null>(null);
  const [fieldRemark, setFieldRemark] = useState<string>('');
  const [fieldPhotoFiles, setFieldPhotoFiles] = useState<File[]>([]);

  // Step 4A: Mark Received Modal
  const receiveTitleId = useId();
  const [receiveTarget, setReceiveTarget] = useState<BOM3DispatchRecord | null>(null);
  const [receiveRemark, setReceiveRemark] = useState<string>('');

  // Step 4B: Short Material Request Modal (Dynamic rows)
  const shortMatTitleId = useId();
  const [shortMatTarget, setShortMatTarget] = useState<BOM3DispatchRecord | null>(null);
  const [shortMatGeneralNote, setShortMatGeneralNote] = useState<string>('');
  const [shortMatRows, setShortMatRows] = useState<Array<{ item_name: string; qty: string }>>([
    { item_name: '', qty: '' },
  ]);

  // Step 6: Raise BOM 3 Query Modal (Batch multi-query + Unsaved Close Guard)
  const queryTitleId = useId();
  const queryUploadAbortRef = useRef<AbortController | null>(null);
  const qKeepEditingBtnRef = useRef<HTMLButtonElement | null>(null);
  const qTypeSelectRef = useRef<HTMLSelectElement | null>(null);
  const [queryTarget, setQueryTarget] = useState<BOM3DispatchRecord | null>(null);
  const [qType, setQType] = useState<string>('');
  const [qBoxNo, setQBoxNo] = useState<string>('');
  const [qBoxNoArea, setQBoxNoArea] = useState<string>('');
  const [qReceivedSize, setQReceivedSize] = useState<string>('');
  const [qRequiredSize, setQRequiredSize] = useState<string>('');
  const [qReason, setQReason] = useState<string>('');
  const [qRemarks, setQRemarks] = useState<string>('');
  const [qFormError, setQFormError] = useState<string>('');
  const [qBatchWarning, setQBatchWarning] = useState<string>('');
  const [qUploadState, setQUploadState] = useState<'idle' | 'uploading' | 'done' | 'error'>('idle');
  const [qUploadProgress, setQUploadProgress] = useState<number>(0);
  const [qUploadMeta, setQUploadMeta] = useState<string>('');
  const [qUploadError, setQUploadError] = useState<string>('');
  const [qUploadedFile, setQUploadedFile] = useState<{
    file_name: string;
    orig_name: string;
    file_url: string;
    is_image?: boolean;
    is_video?: boolean;
  } | null>(null);
  const [savedQueries, setSavedQueries] = useState<Array<{
    queryType: string;
    boxNo: string;
    boxNoOrArea: string;
    receivedSize: string;
    requiredSize: string;
    reasonOfRequirement: string;
    remarks: string;
    uploadedFile: {
      file_name: string;
      orig_name: string;
      file_url: string;
      is_image?: boolean;
      is_video?: boolean;
    };
  }>>([]);
  const [editingQueryIndex, setEditingQueryIndex] = useState<number | null>(null);
  const [qEditorOpen, setQEditorOpen] = useState<boolean>(true);
  const [qShowCloseConfirm, setQShowCloseConfirm] = useState<boolean>(false);

  // Step 7: Resolve BOM 3 Query Modal (Final Resolve vs Initiate Re-Dispatch)
  const resolveQTitleId = useId();
  const resolveUploadAbortRef = useRef<AbortController | null>(null);
  const [resolveQTarget, setResolveQTarget] = useState<BOM3DispatchQuery | null>(null);
  const [resolveQAction, setResolveQAction] = useState<'resolve' | 'redispatch'>('resolve');
  const [resolveQRemarks, setResolveQRemarks] = useState<string>('');
  const [resolveQError, setResolveQError] = useState<string>('');
  const [resolveQUploading, setResolveQUploading] = useState<boolean>(false);
  const [resolveQProgress, setResolveQProgress] = useState<number>(0);
  const [resolveQMeta, setResolveQMeta] = useState<string>('');
  const [resolveQUploadErr, setResolveQUploadErr] = useState<string>('');
  const [resolveQMedia, setResolveQMedia] = useState<BOM3MediaFile[]>([]);

  // BOM 3 Query Comment Modal
  const cmtQTitleId = useId();
  const cmtUploadAbortRef = useRef<AbortController | null>(null);
  const [cmtQTarget, setCmtQTarget] = useState<BOM3DispatchQuery | null>(null);
  const [cmtText, setCmtText] = useState<string>('');
  const [cmtError, setCmtError] = useState<string>('');
  const [cmtUploading, setCmtUploading] = useState<boolean>(false);
  const [cmtProgress, setCmtProgress] = useState<number>(0);
  const [cmtMeta, setCmtMeta] = useState<string>('');
  const [cmtUploadErr, setCmtUploadErr] = useState<string>('');
  const [cmtMedia, setCmtMedia] = useState<BOM3MediaFile[]>([]);

  // BOM 3 Re-Dispatch Upload Modal (Step 1 Mobile for BOM3-QRY-xxxxx)
  const rdTitleId = useId();
  const rdUploadAbortRef = useRef<AbortController | null>(null);
  const [rdTarget, setRdTarget] = useState<BOM3DispatchQuery | null>(null);
  const [rdNoOfBox, setRdNoOfBox] = useState<string>('1');
  const [rdError, setRdError] = useState<string>('');
  const [rdUploading, setRdUploading] = useState<boolean>(false);
  const [rdProgress, setRdProgress] = useState<number>(0);
  const [rdMeta, setRdMeta] = useState<string>('');
  const [rdUploadErr, setRdUploadErr] = useState<string>('');
  const [rdMedia, setRdMedia] = useState<BOM3MediaFile[]>([]);

  // Keep activeStep synced to permitted steps
  useEffect(() => {
    if (availableSteps.length > 0 && !availableSteps.some((s) => s.id === activeStep)) {
      setActiveStep(availableSteps[0].id);
    }
  }, [availableSteps, activeStep]);

  // Sync client context when user switches active client from drawer
  useEffect(() => {
    if (numericClientId > 0) {
      setScopeMode('client');
      setSelectedClientFilter('all');
    } else {
      setScopeMode('all');
    }
  }, [numericClientId]);

  // Debounce search query
  useEffect(() => {
    const t = setTimeout(() => setDebouncedSearch(searchQuery.trim()), 320);
    return () => clearTimeout(t);
  }, [searchQuery]);

  const effectiveQueryClientId = useMemo(() => {
    if (scopeMode === 'client' && numericClientId > 0) {
      return numericClientId;
    }
    if (scopeMode === 'all' && selectedClientFilter !== 'all') {
      return Number(selectedClientFilter);
    }
    return 'all';
  }, [scopeMode, numericClientId, selectedClientFilter]);

  const loadData = async () => {
    setLoading(true);
    setErrorMsg('');
    const res: BOM3DispatchDataResponse | null = await fetchBOM3DispatchData(authToken, {
      clientId: effectiveQueryClientId,
      search: debouncedSearch,
    });

    if (!res) {
      setErrorMsg('Unable to connect to BOM 3 Dispatch API. Please try refreshing.');
      setLoading(false);
      return;
    }

    if (res.permissions) {
      setPerms(res.permissions);
      onPermissionsSync?.(res.permissions);
    }

    if (!res.status) {
      setErrorMsg(res.message || 'Permission denied or no access to BOM 3 Dispatch.');
      setDispatches([]);
      setPendencyList([]);
      setQueriesList([]);
      setLoading(false);
      return;
    }

    setClients(Array.isArray(res.clients) ? res.clients : []);
    setDispatches(Array.isArray(res.dispatches) ? res.dispatches : []);
    setPendencyList(Array.isArray(res.pendency_list) ? res.pendency_list : []);
    setQueriesList(Array.isArray(res.queries_list) ? res.queries_list : []);
    if (res.summary) {
      setSummary(res.summary);
    }
    setLoading(false);
  };

  useEffect(() => {
    loadData();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [authToken, effectiveQueryClientId, debouncedSearch]);

  const notify = (msg: string) => {
    onShowToast?.(msg);
  };

  const openFilePreview = (media: { url: string; title: string; isVideo?: boolean; isImage?: boolean; ext?: string }) => {
    const ext = (media.ext || media.url.split('?')[0].split('.').pop() || '').toLowerCase().replace('.', '');
    if (media.isVideo || ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'].includes(ext)) {
      setPreviewMedia({ title: media.title, url: media.url, type: 'video' });
    } else if (media.isImage || ['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext)) {
      setPreviewMedia({ title: media.title, url: media.url, type: 'image' });
    } else {
      window.open(media.url, '_blank', 'noopener,noreferrer');
    }
  };

  // --- Handlers: Step 2 Factory Verify ---
  const handleConfirmAccept = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!acceptTarget) return;
    setSubmitting(true);
    const res = await submitBOM3FactoryVerify(authToken, {
      clientId: acceptTarget.client_id,
      dispatchId: acceptTarget.id,
      actionType: 'accept',
      remark: acceptRemark.trim(),
    });
    setSubmitting(false);
    notify(res.message);
    if (res.status) {
      setAcceptTarget(null);
      setAcceptRemark('');
      loadData();
    }
  };

  const openRejectModal = (row: BOM3DispatchRecord) => {
    setRejectTarget(row);
    setRejectRemark('');
    setRejectUploading(false);
    setRejectProgress(0);
    setRejectProgressMeta('');
    setRejectUploadError('');
    setRejectUploadedMedia([]);
  };

  const handleRejectFileSelect = async (files: FileList | null) => {
    if (!rejectTarget || !files || files.length === 0) return;
    setRejectUploading(true);
    setRejectProgress(0);
    setRejectProgressMeta(`Preparing ${files.length} file(s)...`);
    setRejectUploadError('');
    setRejectUploadedMedia([]);

    const res = await uploadBOM3RejectMediaWithProgress(
      authToken,
      rejectTarget.client_id,
      rejectTarget.id,
      files,
      (pct, loaded, total) => {
        setRejectProgress(pct);
        setRejectProgressMeta(`${pct}% (${formatBytesToMb(loaded)} MB / ${formatBytesToMb(total)} MB)`);
      }
    );

    setRejectUploading(false);
    if (res.status && res.files && res.files.length > 0) {
      setRejectProgress(100);
      setRejectProgressMeta(`100% Confirmed (${res.files.length} file${res.files.length > 1 ? 's' : ''} uploaded)`);
      setRejectUploadedMedia(res.files);
      notify(res.message);
    } else {
      setRejectProgress(0);
      setRejectProgressMeta('');
      setRejectUploadError(res.message || 'Upload failed.');
      setRejectUploadedMedia([]);
    }
  };

  const handleConfirmReject = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!rejectTarget || rejectUploadedMedia.length === 0 || !rejectRemark.trim()) return;
    setSubmitting(true);
    const res = await submitBOM3FactoryVerify(authToken, {
      clientId: rejectTarget.client_id,
      dispatchId: rejectTarget.id,
      actionType: 'reject',
      remark: rejectRemark.trim(),
      rejectMedia: rejectUploadedMedia,
    });
    setSubmitting(false);
    notify(res.message);
    if (res.status) {
      setRejectTarget(null);
      loadData();
    }
  };

  // --- Handlers: Step 3 Field Dispatch ---
  const openFieldDispatchModal = (row: BOM3DispatchRecord) => {
    setFieldTarget(row);
    setFieldRemark('');
    setFieldPhotoFiles([]);
  };

  const handleConfirmFieldDispatch = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!fieldTarget || fieldPhotoFiles.length === 0) {
      notify('Please upload at least one Field Dispatch check photo or video.');
      return;
    }
    setSubmitting(true);
    const res = await submitBOM3FieldDispatch(authToken, {
      clientId: fieldTarget.client_id,
      dispatchId: fieldTarget.id,
      fieldRemark: fieldRemark.trim(),
      photos: fieldPhotoFiles,
    });
    setSubmitting(false);
    notify(res.message);
    if (res.status) {
      setFieldTarget(null);
      loadData();
    }
  };

  // --- Handlers: Step 4 Site Receive & Short Material Request ---
  const handleConfirmReceived = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!receiveTarget) return;
    setSubmitting(true);
    const res = await submitBOM3MarkReceived(authToken, {
      clientId: receiveTarget.client_id,
      dispatchId: receiveTarget.id,
      receivedRemark: receiveRemark.trim(),
    });
    setSubmitting(false);
    notify(res.message);
    if (res.status) {
      setReceiveTarget(null);
      setReceiveRemark('');
      loadData();
    }
  };

  const openShortMaterialModal = (row: BOM3DispatchRecord) => {
    setShortMatTarget(row);
    setShortMatGeneralNote('');
    setShortMatRows([{ item_name: '', qty: '' }]);
  };

  const handleAddShortRow = () => {
    setShortMatRows((prev) => [...prev, { item_name: '', qty: '' }]);
  };

  const handleRemoveShortRow = (idx: number) => {
    setShortMatRows((prev) => (prev.length > 1 ? prev.filter((_, i) => i !== idx) : prev));
  };

  const handleUpdateShortRow = (idx: number, field: 'item_name' | 'qty', val: string) => {
    setShortMatRows((prev) => prev.map((r, i) => (i === idx ? { ...r, [field]: val } : r)));
  };

  const handleSubmitShortMaterial = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!shortMatTarget) return;
    const validItems = shortMatRows
      .map((r) => ({ item_name: r.item_name.trim(), qty: r.qty.trim() }))
      .filter((r) => r.item_name !== '' && r.qty !== '');

    if (validItems.length === 0) {
      notify('Please enter at least one Short Material Item and Qty.');
      return;
    }

    setSubmitting(true);
    const res = await submitBOM3ReportPendency(authToken, {
      clientId: shortMatTarget.client_id,
      dispatchId: shortMatTarget.id,
      receivedRemark: shortMatGeneralNote.trim(),
      items: validItems,
    });
    setSubmitting(false);
    notify(res.message);
    if (res.status) {
      setShortMatTarget(null);
      loadData();
    }
  };

  // --- Handlers: Step 5 Resolve Short Material Item ---
  const handleResolveItem = async (item: BOM3PendencyItem) => {
    setSubmitting(true);
    const res = await resolveBOM3PendencyItem(authToken, item.id);
    setSubmitting(false);
    notify(res.message);
    if (res.status) {
      loadData();
    }
  };

  // --- Handlers: Step 6 Raise Query (Batch Multi-Query + Unsaved Close Guard) ---
  const resetQueryEditorDraft = () => {
    if (queryUploadAbortRef.current) {
      queryUploadAbortRef.current.abort();
      queryUploadAbortRef.current = null;
    }
    setEditingQueryIndex(null);
    setQType('');
    setQBoxNo('');
    setQBoxNoArea('');
    setQReceivedSize('');
    setQRequiredSize('');
    setQReason('');
    setQRemarks('');
    setQFormError('');
    setQBatchWarning('');
    setQUploadState('idle');
    setQUploadProgress(0);
    setQUploadMeta('');
    setQUploadError('');
    setQUploadedFile(null);
  };

  const hasUnsavedQueryDraft = () => {
    if (!qEditorOpen) return false;
    return Boolean(
      qUploadState === 'uploading' ||
      qType.trim() ||
      qBoxNo.trim() ||
      qBoxNoArea.trim() ||
      qReceivedSize.trim() ||
      qRequiredSize.trim() ||
      qReason.trim() ||
      qRemarks.trim() ||
      qUploadedFile?.file_name
    );
  };

  const openRaiseQueryModal = (row: BOM3DispatchRecord) => {
    resetQueryEditorDraft();
    setSavedQueries([]);
    setQEditorOpen(true);
    setQShowCloseConfirm(false);
    setQueryTarget(row);
  };

  const forceCloseRaiseQueryModal = () => {
    resetQueryEditorDraft();
    setSavedQueries([]);
    setQEditorOpen(true);
    setQShowCloseConfirm(false);
    setQueryTarget(null);
  };

  const requestCloseRaiseQueryModal = () => {
    if (submitting) return;
    if (savedQueries.length > 0 || hasUnsavedQueryDraft()) {
      setQShowCloseConfirm(true);
      requestAnimationFrame(() => qKeepEditingBtnRef.current?.focus());
      return;
    }
    forceCloseRaiseQueryModal();
  };

  const handleAddNewQueryClick = () => {
    setQShowCloseConfirm(false);
    setQBatchWarning('');
    if (qEditorOpen && hasUnsavedQueryDraft()) {
      setQFormError('Please click "Save Query" or "Discard Draft" on the current query before adding another query.');
      return;
    }
    resetQueryEditorDraft();
    setQEditorOpen(true);
    requestAnimationFrame(() => qTypeSelectRef.current?.focus());
  };

  const handleDiscardQueryDraft = () => {
    resetQueryEditorDraft();
    if (savedQueries.length > 0) {
      setQEditorOpen(false);
    } else {
      setQEditorOpen(true);
    }
  };

  const handleSaveQueryItem = () => {
    setQFormError('');
    setQBatchWarning('');

    if (!qType) {
      setQFormError('Please select a Query Type.');
      qTypeSelectRef.current?.focus();
      return;
    }
    if (qType === 'Size Issue — Cut list Error' && (!qBoxNo.trim() || !qReceivedSize.trim() || !qRequiredSize.trim())) {
      setQFormError('Please fill Box No, Received Size, and Required Size.');
      return;
    }
    if (qType === 'Validation Error / Additional Requirement' && (!qBoxNoArea.trim() || !qReason.trim() || !qRequiredSize.trim())) {
      setQFormError('Please fill Box No or Area, Reason of Requirement, and Required Size.');
      return;
    }
    if (!qRemarks.trim()) {
      setQFormError('Please enter Remarks for this query.');
      return;
    }
    if (qUploadState !== 'done' || !qUploadedFile?.file_name) {
      setQFormError('Please upload a file and wait for upload confirmation before saving this query.');
      return;
    }

    const item = {
      queryType: qType,
      boxNo: qType === 'Size Issue — Cut list Error' ? qBoxNo.trim() : '',
      boxNoOrArea: qType === 'Validation Error / Additional Requirement' ? qBoxNoArea.trim() : '',
      receivedSize: qType === 'Size Issue — Cut list Error' ? qReceivedSize.trim() : '',
      requiredSize:
        qType === 'Size Issue — Cut list Error' || qType === 'Validation Error / Additional Requirement'
          ? qRequiredSize.trim()
          : '',
      reasonOfRequirement: qType === 'Validation Error / Additional Requirement' ? qReason.trim() : '',
      remarks: qRemarks.trim(),
      uploadedFile: { ...qUploadedFile },
    };

    setSavedQueries((prev) => {
      if (editingQueryIndex !== null && editingQueryIndex >= 0 && editingQueryIndex < prev.length) {
        return prev.map((existing, i) => (i === editingQueryIndex ? item : existing));
      }
      return [...prev, item];
    });

    resetQueryEditorDraft();
    setQEditorOpen(false);
  };

  const handleEditSavedQuery = (idx: number) => {
    const item = savedQueries[idx];
    if (!item) return;
    if (queryUploadAbortRef.current) {
      queryUploadAbortRef.current.abort();
      queryUploadAbortRef.current = null;
    }
    setQShowCloseConfirm(false);
    setQBatchWarning('');
    setQFormError('');
    setEditingQueryIndex(idx);
    setQEditorOpen(true);
    setQType(item.queryType);
    setQBoxNo(item.boxNo);
    setQBoxNoArea(item.boxNoOrArea);
    setQReceivedSize(item.receivedSize);
    setQRequiredSize(item.requiredSize);
    setQReason(item.reasonOfRequirement);
    setQRemarks(item.remarks);
    setQUploadedFile(item.uploadedFile);
    setQUploadState('done');
    setQUploadProgress(100);
    setQUploadMeta(`${item.uploadedFile.orig_name || item.uploadedFile.file_name} attached`);
    setQUploadError('');
    requestAnimationFrame(() => qTypeSelectRef.current?.focus());
  };

  const handleRemoveSavedQuery = (idx: number) => {
    setSavedQueries((prev) => {
      const next = prev.filter((_, i) => i !== idx);
      if (editingQueryIndex === idx) {
        resetQueryEditorDraft();
        setQEditorOpen(next.length === 0);
      } else if (editingQueryIndex !== null && editingQueryIndex > idx) {
        setEditingQueryIndex(editingQueryIndex - 1);
      }
      if (next.length === 0) {
        setQEditorOpen(true);
      }
      return next;
    });
  };

  const handleBom3QueryFileSelect = async (files: FileList | null) => {
    const file = files && files[0];
    if (!queryTarget || !file) return;
    if (queryUploadAbortRef.current) {
      queryUploadAbortRef.current.abort();
    }
    const controller = new AbortController();
    queryUploadAbortRef.current = controller;

    setQUploadState('uploading');
    setQUploadProgress(0);
    setQUploadMeta(`Uploading ${file.name}...`);
    setQUploadError('');
    setQUploadedFile(null);
    setQFormError('');

    const res = await uploadBOM3QueryMediaWithProgress(
      authToken,
      file,
      queryTarget.id,
      queryTarget.client_id,
      (pct, loaded, total) => {
        setQUploadProgress(pct);
        setQUploadMeta(`${pct}% (${formatBytesToMb(loaded)} MB / ${formatBytesToMb(total)} MB)`);
      },
      controller.signal
    );

    if (controller.signal.aborted) return;

    if (res.status && res.file_name) {
      setQUploadState('done');
      setQUploadProgress(100);
      setQUploadMeta(`${res.orig_name || file.name} uploaded successfully! Click Save Query to add it to your batch.`);
      setQUploadedFile({
        file_name: res.file_name,
        orig_name: res.orig_name || file.name,
        file_url: res.file_url || '',
        is_image: res.is_image,
        is_video: res.is_video,
      });
    } else {
      setQUploadState('error');
      setQUploadProgress(0);
      setQUploadMeta('');
      setQUploadError(res.message || 'Upload failed.');
      setQUploadedFile(null);
    }
  };

  const handleSubmitBom3Query = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!queryTarget) return;

    setQBatchWarning('');
    if (qUploadState === 'uploading') {
      setQBatchWarning('A file upload is still in progress. Please wait for it to finish.');
      return;
    }
    if (qEditorOpen && hasUnsavedQueryDraft()) {
      setQBatchWarning('You have an unsaved query draft open below. Please click "Save Query" to include it, or "Discard Draft" before submitting.');
      return;
    }
    if (savedQueries.length === 0) {
      setQBatchWarning('Please save at least one query using the "Save Query" button before submitting.');
      return;
    }

    setSubmitting(true);
    const res = await submitBOM3QueriesBatch(authToken, {
      dispatchId: queryTarget.id,
      clientId: queryTarget.client_id,
      queries: savedQueries.map((item) => ({
        queryType: item.queryType,
        boxNo: item.boxNo || undefined,
        boxNoOrArea: item.boxNoOrArea || undefined,
        receivedSize: item.receivedSize || undefined,
        requiredSize: item.requiredSize || undefined,
        reasonOfRequirement: item.reasonOfRequirement || undefined,
        remarks: item.remarks,
        uploadedFileName: item.uploadedFile.file_name,
      })),
    });
    setSubmitting(false);

    if (res.status) {
      notify(res.message);
      forceCloseRaiseQueryModal();
      loadData();
    } else {
      setQBatchWarning(res.message || 'Failed to submit BOM 3 queries.');
    }
  };

  // --- Handlers: Step 7 Resolve BOM 3 Query ---
  const openResolveQueryModal = (q: BOM3DispatchQuery) => {
    if (resolveUploadAbortRef.current) {
      resolveUploadAbortRef.current.abort();
      resolveUploadAbortRef.current = null;
    }
    setResolveQTarget(q);
    setResolveQAction('resolve');
    setResolveQRemarks('');
    setResolveQError('');
    setResolveQUploading(false);
    setResolveQProgress(0);
    setResolveQMeta('');
    setResolveQUploadErr('');
    setResolveQMedia([]);
  };

  const closeResolveQueryModal = () => {
    if (resolveUploadAbortRef.current) {
      resolveUploadAbortRef.current.abort();
      resolveUploadAbortRef.current = null;
    }
    setResolveQTarget(null);
  };

  const handleBom3ResolveFiles = async (files: FileList | null) => {
    if (!resolveQTarget || !files || files.length === 0) return;
    if (resolveUploadAbortRef.current) {
      resolveUploadAbortRef.current.abort();
    }
    const controller = new AbortController();
    resolveUploadAbortRef.current = controller;

    setResolveQUploading(true);
    setResolveQProgress(0);
    setResolveQMeta(`Uploading ${files.length} file(s)...`);
    setResolveQUploadErr('');

    const res = await uploadBOM3QueryResolveMediaWithProgress(
      authToken,
      files,
      resolveQTarget.id,
      resolveQTarget.client_id,
      (pct, loaded, total) => {
        setResolveQProgress(pct);
        setResolveQMeta(`${pct}% (${formatBytesToMb(loaded)} MB / ${formatBytesToMb(total)} MB)`);
      },
      controller.signal
    );

    if (controller.signal.aborted) return;
    setResolveQUploading(false);

    if (res.status && res.files) {
      setResolveQProgress(100);
      setResolveQMeta(`${res.files.length} proof file(s) uploaded.`);
      setResolveQMedia(res.files);
    } else {
      setResolveQProgress(0);
      setResolveQMeta('');
      setResolveQUploadErr(res.message || 'Upload failed.');
    }
  };

  const handleSubmitResolveQuery = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!resolveQTarget || !resolveQRemarks.trim() || resolveQUploading) return;

    setSubmitting(true);
    setResolveQError('');
    const res = await submitBOM3QueryResolve(authToken, {
      queryId: resolveQTarget.id,
      clientId: resolveQTarget.client_id,
      resolveRemarks: resolveQRemarks.trim(),
      resolveMedia: resolveQMedia,
      resolutionAction: resolveQAction,
    });
    setSubmitting(false);

    if (res.status) {
      notify(res.message);
      closeResolveQueryModal();
      loadData();
    } else {
      setResolveQError(res.message || 'Failed to update query.');
    }
  };

  // --- Handlers: BOM 3 Query Standalone Comment ---
  const openCommentQueryModal = (q: BOM3DispatchQuery) => {
    if (cmtUploadAbortRef.current) {
      cmtUploadAbortRef.current.abort();
      cmtUploadAbortRef.current = null;
    }
    setCmtQTarget(q);
    setCmtText('');
    setCmtError('');
    setCmtUploading(false);
    setCmtProgress(0);
    setCmtMeta('');
    setCmtUploadErr('');
    setCmtMedia([]);
  };

  const closeCommentQueryModal = () => {
    if (cmtUploadAbortRef.current) {
      cmtUploadAbortRef.current.abort();
      cmtUploadAbortRef.current = null;
    }
    setCmtQTarget(null);
  };

  const handleBom3CmtFiles = async (files: FileList | null) => {
    if (!cmtQTarget || !files || files.length === 0) return;
    if (cmtUploadAbortRef.current) cmtUploadAbortRef.current.abort();
    const controller = new AbortController();
    cmtUploadAbortRef.current = controller;

    setCmtUploading(true);
    setCmtProgress(0);
    setCmtMeta(`Uploading ${files.length} file(s)...`);
    setCmtUploadErr('');

    const res = await uploadBOM3QueryResolveMediaWithProgress(
      authToken,
      files,
      cmtQTarget.id,
      cmtQTarget.client_id,
      (pct, loaded, total) => {
        setCmtProgress(pct);
        setCmtMeta(`${pct}% (${formatBytesToMb(loaded)} MB / ${formatBytesToMb(total)} MB)`);
      },
      controller.signal
    );

    if (controller.signal.aborted) return;
    setCmtUploading(false);
    if (res.status && res.files) {
      setCmtProgress(100);
      setCmtMeta(`${res.files.length} file(s) attached.`);
      setCmtMedia(res.files);
    } else {
      setCmtProgress(0);
      setCmtMeta('');
      setCmtUploadErr(res.message || 'Upload failed.');
    }
  };

  const handleSubmitCommentQuery = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!cmtQTarget || !cmtText.trim() || cmtUploading) return;
    setSubmitting(true);
    setCmtError('');
    const res = await addBOM3QueryComment(authToken, {
      queryId: cmtQTarget.id,
      clientId: cmtQTarget.client_id,
      commentText: cmtText.trim(),
      commentMedia: cmtMedia,
    });
    setSubmitting(false);
    if (res.status) {
      notify(res.message);
      closeCommentQueryModal();
      loadData();
    } else {
      setCmtError(res.message || 'Failed to add comment.');
    }
  };

  // --- Handlers: BOM 3 Upload Re-Dispatch (Step 1 Mobile) ---
  const openRedispatchModal = (q: BOM3DispatchQuery) => {
    if (rdUploadAbortRef.current) {
      rdUploadAbortRef.current.abort();
      rdUploadAbortRef.current = null;
    }
    setRdTarget(q);
    setRdNoOfBox(q.dispatch_no_of_box || '1');
    setRdError('');
    setRdUploading(false);
    setRdProgress(0);
    setRdMeta('');
    setRdUploadErr('');
    setRdMedia([]);
  };

  const closeRedispatchModal = () => {
    if (rdUploadAbortRef.current) {
      rdUploadAbortRef.current.abort();
      rdUploadAbortRef.current = null;
    }
    setRdTarget(null);
  };

  const handleBom3RdFiles = async (files: FileList | null) => {
    if (!rdTarget || !files || files.length === 0) return;
    if (rdUploadAbortRef.current) rdUploadAbortRef.current.abort();
    const controller = new AbortController();
    rdUploadAbortRef.current = controller;

    setRdUploading(true);
    setRdProgress(0);
    setRdMeta(`Uploading ${files.length} file(s)...`);
    setRdUploadErr('');

    const res = await uploadBOM3StepMediaWithProgress(
      authToken,
      files,
      rdTarget.client_id,
      (pct, loaded, total) => {
        setRdProgress(pct);
        setRdMeta(`${pct}% (${formatBytesToMb(loaded)} MB / ${formatBytesToMb(total)} MB)`);
      },
      controller.signal
    );

    if (controller.signal.aborted) return;
    setRdUploading(false);
    if (res.status && res.files) {
      setRdProgress(100);
      setRdMeta(`${res.files.length} file(s) uploaded.`);
      setRdMedia(res.files);
    } else {
      setRdProgress(0);
      setRdMeta('');
      setRdUploadErr(res.message || 'Upload failed.');
    }
  };

  const handleSubmitRedispatch = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!rdTarget || rdMedia.length === 0 || !rdNoOfBox.trim() || rdUploading) return;
    setSubmitting(true);
    setRdError('');
    const res = await createBOM3QueryRedispatch(authToken, {
      queryId: rdTarget.id,
      clientId: rdTarget.client_id,
      noOfBox: rdNoOfBox.trim(),
      uploadMedia: rdMedia,
    });
    setSubmitting(false);
    if (res.status) {
      notify(res.message);
      closeRedispatchModal();
      loadData();
    } else {
      setRdError(res.message || 'Failed to create BOM 3 Re-Dispatch.');
    }
  };

  const filteredPendencyList = useMemo(() => {
    if (step5Filter === 'all') return pendencyList;
    return pendencyList.filter((p) => p.status === step5Filter);
  }, [pendencyList, step5Filter]);

  const pendingRedispatchQueries = useMemo(() => {
    return queriesList.filter((q) => {
      const st = q.status || 'Pending';
      if (st !== 'Re-Dispatch Required' && st !== 'Re-Dispatch Received') return false;
      const rd = q.linked_redispatch;
      const active = Boolean(rd && rd.status !== 'Rejected' && rd.status !== 'Reject' && rd.status !== 'Received');
      return !active && st === 'Re-Dispatch Required';
    });
  }, [queriesList]);

  const filteredQueriesList = useMemo(() => {
    if (step7Filter === 'all') return queriesList;
    return queriesList.filter((q) => (q.status || 'Pending') === step7Filter);
  }, [queriesList, step7Filter]);

  const step6Dispatches = useMemo(() => {
    return dispatches.filter(
      (d) =>
        ['Field Dispatched', 'Received', 'Short Material Request', 'Pendency Reported'].includes(d.status) ||
        (Array.isArray(d.queries) && d.queries.length > 0)
    );
  }, [dispatches]);

  const hasShortWarning = summary.short_material_open > 0 || dispatches.some((d) => d.pending_short_count > 0);

  return (
    <div className="space-y-4 pb-6">
      {/* Header + Refresh */}
      <div className="flex items-start justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <div>
          <div className="flex items-center gap-2">
            <div className="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
              <Package size={18} />
            </div>
            <div>
              <h2 className="text-base font-bold text-slate-900">BOM 3 Dispatch</h2>
              <p className="text-xs text-slate-500">
                Mobile Verification, Receiving &amp; Query Workflow (Steps 2–7)
              </p>
            </div>
          </div>
        </div>
        <button
          type="button"
          onClick={loadData}
          disabled={loading}
          className="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 disabled:opacity-50"
        >
          <RefreshCw size={14} className={loading ? 'animate-spin' : ''} />
          <span>Refresh</span>
        </button>
      </div>

      {/* Scope Toggle + Client Filter + Search */}
      <div className="space-y-2.5 rounded-2xl border border-slate-200 bg-white p-3.5 shadow-xs">
        <div className="flex flex-wrap items-center gap-2">
          {numericClientId > 0 && (
            <button
              type="button"
              onClick={() => {
                setScopeMode('client');
                setSelectedClientFilter('all');
              }}
              className={`rounded-xl px-3 py-1.5 text-xs font-semibold transition ${
                scopeMode === 'client'
                  ? 'bg-slate-900 text-white shadow-xs'
                  : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
              }`}
            >
              This Client{clientName ? `: ${clientName}` : ''}
            </button>
          )}
          <button
            type="button"
            onClick={() => setScopeMode('all')}
            className={`rounded-xl px-3 py-1.5 text-xs font-semibold transition ${
              scopeMode === 'all'
                ? 'bg-slate-900 text-white shadow-xs'
                : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
            }`}
          >
            All Clients
          </button>
        </div>

        <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
          {scopeMode === 'all' && (
            <div className="relative">
              <Filter size={14} className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
              <select
                value={selectedClientFilter}
                onChange={(e) => setSelectedClientFilter(e.target.value)}
                className="w-full rounded-xl border border-slate-200 bg-slate-50 py-2 pl-9 pr-3 text-xs font-medium text-slate-800 focus:border-blue-500 focus:bg-white focus:outline-none"
                aria-label="Filter by client"
              >
                <option value="all">All Permitted Clients ({clients.length})</option>
                {clients.map((c) => (
                  <option key={c.client_id} value={String(c.client_id)}>
                    {c.name} ({c.client_sr_id && c.client_sr_id !== '-' ? c.client_sr_id : `HC${c.client_id}`}) — {c.dispatch_count ?? 0} file(s)
                  </option>
                ))}
              </select>
            </div>
          )}

          <div className={`relative ${scopeMode !== 'all' ? 'sm:col-span-2' : ''}`}>
            <Search size={14} className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
            <input
              type="search"
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
              placeholder="Search client, BOM 3 file, packets, or short item..."
              className="w-full rounded-xl border border-slate-200 bg-slate-50 py-2 pl-9 pr-3 text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:bg-white focus:outline-none"
            />
          </div>
        </div>
      </div>

      {/* Warning Banner for Open Short Material Items */}
      {hasShortWarning && (
        <div className="flex items-start gap-2.5 rounded-2xl border border-amber-300 bg-amber-50 p-3.5 text-amber-900">
          <AlertTriangle size={18} className="mt-0.5 shrink-0 text-amber-600" />
          <div className="text-xs">
            <p className="font-bold">Short Material Warning</p>
            <p className="text-amber-800">
              {summary.short_material_open} Short Material item(s) pending resolution against BOM 3 Dispatch files.
            </p>
          </div>
        </div>
      )}

      {/* Error / No Permission State */}
      {!loading && errorMsg && (
        <div className="rounded-2xl border border-rose-200 bg-rose-50 p-5 text-center">
          <Lock size={24} className="mx-auto mb-2 text-rose-500" />
          <p className="text-sm font-bold text-rose-900">Access Restricted</p>
          <p className="mt-1 text-xs text-rose-700">{errorMsg}</p>
        </div>
      )}

      {!loading && !errorMsg && availableSteps.length === 0 && (
        <div className="rounded-2xl border border-slate-200 bg-white p-6 text-center">
          <Lock size={24} className="mx-auto mb-2 text-slate-400" />
          <p className="text-sm font-bold text-slate-800">No Mobile Workflow Steps Permitted</p>
          <p className="mt-1 text-xs text-slate-500">
            Your role currently does not have Step 2–7 Operation Permissions enabled for BOM 3 Dispatch.
          </p>
        </div>
      )}

      {/* Permission-Filtered Step Tabs (Steps 2-5 Only) */}
      {availableSteps.length > 0 && (
        <>
          <div className="flex gap-1.5 overflow-x-auto pb-1 no-scrollbar">
            {availableSteps.map((step) => {
              const active = activeStep === step.id;
              return (
                <button
                  key={step.id}
                  type="button"
                  onClick={() => setActiveStep(step.id)}
                  className={`shrink-0 rounded-xl border px-3.5 py-2 text-xs font-bold transition ${
                    active
                      ? 'border-blue-600 bg-blue-600 text-white shadow-xs'
                      : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                  }`}
                >
                  {step.label}
                </button>
              );
            })}
          </div>

          {/* Loading Skeleton */}
          {loading && (
            <div className="space-y-3">
              {[1, 2].map((n) => (
                <div key={n} className="h-36 animate-pulse rounded-2xl border border-slate-200 bg-slate-100" />
              ))}
            </div>
          )}

          {/* STEP 2, 3, 4, 6: Dispatch File Cards */}
          {!loading && !errorMsg && activeStep !== 'step5' && activeStep !== 'step7' && (
            <>
              {(activeStep === 'step6' ? step6Dispatches : dispatches).length === 0 ? (
                <div className="rounded-2xl border border-slate-200 bg-white p-6 text-center">
                  <FileText size={24} className="mx-auto mb-2 text-slate-400" />
                  <p className="text-sm font-bold text-slate-800">
                    {activeStep === 'step6'
                      ? 'No Field Dispatched / Received BOM 3 Files Yet'
                      : 'No BOM 3 Dispatch Files Found'}
                  </p>
                  <p className="mt-1 text-xs text-slate-500">
                    {activeStep === 'step6'
                      ? 'BOM 3 Raise Query is available after Field Dispatch check is completed.'
                      : 'Initial BOM 3 Dispatch uploads are managed on Web CRM. Uploaded files appear here for workflow steps.'}
                  </p>
                  {scopeMode === 'client' && (
                    <button
                      type="button"
                      onClick={() => setScopeMode('all')}
                      className="mt-3 inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800"
                    >
                      Show All Clients&apos; BOM 3 Dispatches
                    </button>
                  )}
                </div>
              ) : (
                <div className="space-y-2.5">
                  {(() => {
                    const activeRows = activeStep === 'step6' ? step6Dispatches : dispatches;
                    const allExpanded = activeRows.length > 0 && activeRows.every((r) => expandedDispatchIds.has(r.id));
                    return (
                      activeRows.length > 1 && (
                        <div className="flex items-center justify-between px-1 text-[11px] text-slate-500">
                          <span>{activeRows.length} items &mdash; tap any item to expand details</span>
                          <button
                            type="button"
                            onClick={() =>
                              setExpandedDispatchIds(allExpanded ? new Set() : new Set(activeRows.map((r) => r.id)))
                            }
                            className="font-bold text-indigo-600 hover:text-indigo-800 cursor-pointer"
                          >
                            {allExpanded ? 'Collapse All' : 'Expand All'}
                          </button>
                        </div>
                      )
                    );
                  })()}
                  {(activeStep === 'step6' ? step6Dispatches : dispatches).map((row) => {
                    const isExpanded = expandedDispatchIds.has(row.id);
                    const qCount = Array.isArray(row.queries) ? row.queries.length : 0;
                    const canStep2 = Boolean(perms?.is_admin || perms?.step2_factory_verify);
                    const canStep3 = Boolean(perms?.is_admin || perms?.step3_field_dispatch);
                    const canStep4 = Boolean(perms?.is_admin || perms?.step4_short_material);
                    const canStep5 = Boolean(perms?.is_admin || perms?.step5_short_material_list);
                    const canStep6 = Boolean(perms?.is_admin || perms?.step6_query);
                    const canStep7 = Boolean(perms?.is_admin || perms?.step7_resolve_query);
                    const canRaiseBom3QueryNow = ['Field Dispatched', 'Received', 'Short Material Request', 'Pendency Reported'].includes(row.status);
                    return (
                      <div
                        key={row.id}
                        className={`rounded-2xl border shadow-xs transition overflow-hidden ${
                          row.pending_short_count > 0
                            ? 'border-amber-300 bg-amber-50/40'
                            : 'border-slate-200 bg-white'
                        }`}
                      >
                        <button
                          type="button"
                          aria-expanded={isExpanded}
                          onClick={() => toggleDispatchExpand(row.id)}
                          className="w-full p-3.5 text-left flex items-center justify-between gap-2.5 hover:bg-slate-50/80 transition-colors cursor-pointer"
                        >
                          <div className="min-w-0 flex-1">
                            <div className="flex flex-wrap items-center gap-1.5">
                              <span className="text-sm font-bold text-slate-900 break-words">{row.file_name}</span>
                              {Boolean(row.parent_query_id) && (
                                <span className="inline-flex items-center gap-1 rounded-full bg-purple-100 px-2 py-0.5 text-[10px] font-bold text-purple-800 border border-purple-200">
                                  <RotateCcw size={10} />
                                  Re-Dispatch{row.parent_query_code ? ` (${row.parent_query_code})` : ''}
                                </span>
                              )}
                              {row.bom_file_name && (
                                <span className="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-semibold text-blue-700 border border-blue-200">
                                  <Layers size={10} />
                                  {row.bom_file_name}
                                </span>
                              )}
                            </div>
                            <div className="mt-1 flex flex-wrap items-center gap-1.5 text-[11px]">
                              <span className="font-bold text-slate-700">{row.client_name}</span>
                              <span className="inline-flex items-center rounded bg-blue-50 border border-blue-200 px-1.5 py-0.5 font-mono text-[10px] font-bold text-blue-700 shrink-0">
                                {row.client_sr_id && row.client_sr_id !== '-' ? row.client_sr_id : `HC${row.client_id}`}
                              </span>
                              <span className="text-slate-400">&bull; Packets: {row.no_of_box || '-'}</span>
                              {row.pending_short_count > 0 && (
                                <span className="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800">
                                  {row.pending_short_count} Short
                                </span>
                              )}
                              {(canStep6 || canStep7) && qCount > 0 && (
                                <span className="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-bold text-rose-800">
                                  {qCount} {qCount === 1 ? 'Query' : 'Queries'}
                                </span>
                              )}
                            </div>
                          </div>
                          <div className="flex items-center gap-2 shrink-0">
                            <span
                              className={`rounded-full border px-2.5 py-1 text-[10px] font-bold ${getStatusBadgeStyle(row.status)}`}
                            >
                              {row.status}
                            </span>
                            <ChevronDown
                              size={16}
                              className={`text-slate-400 transition-transform duration-200 ${isExpanded ? 'rotate-180 text-slate-700' : ''}`}
                            />
                          </div>
                        </button>

                        {isExpanded && (
                          <div className="border-t border-slate-100 p-4 pt-3">
                            <div className="space-y-0.5 text-[11px]">
                              {row.client_region && row.client_region !== '-' && (
                                <p className="text-slate-500">
                                  <span className="font-semibold text-slate-600">Region:</span> {row.client_region}
                                </p>
                              )}
                              <p className="text-slate-700 flex items-start gap-1">
                                <User size={12} className="text-blue-600 shrink-0 mt-0.5" />
                                <span>
                                  <span className="font-semibold">PM:</span> {row.project_manager || '-'}
                                </span>
                              </p>
                              <p className="text-slate-500 flex items-start gap-1">
                                <MapPin size={12} className="text-rose-500 shrink-0 mt-0.5" />
                                <span className="break-words">
                                  <span className="font-semibold text-slate-600">Address:</span> {row.client_address || '-'}
                                </span>
                              </p>
                            </div>

                            {row.pending_short_count > 0 && (
                              <div className="mt-2.5 flex flex-wrap items-center justify-between gap-2 rounded-lg bg-amber-100 px-2.5 py-1.5 text-[11px] font-bold text-amber-900">
                                <span className="inline-flex items-center gap-1.5">
                                  <AlertTriangle size={12} className="text-amber-700" />
                                  Short Material Warning ({row.pending_short_count} Item{row.pending_short_count > 1 ? 's' : ''} Pending)
                                </span>
                                {canStep5 && (
                                  <button
                                    type="button"
                                    onClick={() => setActiveStep('step5')}
                                    className="rounded bg-white px-2 py-0.5 text-[10px] font-bold text-amber-900 border border-amber-300 hover:bg-amber-50 cursor-pointer"
                                  >
                                    View Short List
                                  </button>
                                )}
                              </div>
                            )}

                            {/* Key Info Grid */}
                            <div className="mt-3 grid grid-cols-2 gap-2 rounded-xl bg-slate-50 p-2.5 text-xs">
                              <div>
                                <span className="text-[10px] font-semibold uppercase tracking-wide text-slate-400">No of Packets</span>
                                <p className="font-bold text-slate-800">{row.no_of_box || '-'}</p>
                              </div>
                              <div>
                                <span className="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Uploaded By</span>
                                <p className="font-semibold text-slate-800 truncate">{row.uploaded_by_name || 'CRM User'}</p>
                                <p className="text-[10px] text-slate-400">{row.created_at || '-'}</p>
                              </div>
                            </div>

                            {/* Attachments: Uploaded File + Bom 3 Dispatch Photos */}
                            <div className="mt-3 flex flex-wrap items-center gap-2">
                              {row.pdf_file_url && (
                                <button
                                  type="button"
                                  onClick={() =>
                                    openFilePreview({
                                      url: row.pdf_file_url!,
                                      title: `${row.file_name} (Uploaded File)`,
                                      isImage: row.pdf_is_image,
                                      ext: row.pdf_file_ext || undefined,
                                    })
                                  }
                                  className="inline-flex items-center gap-1.5 rounded-xl border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100"
                                >
                                  {row.pdf_is_image ? <ImageIcon size={13} /> : <FileText size={13} />}
                                  <span>{row.pdf_is_image ? 'View Uploaded File' : 'Open PDF File'}</span>
                                  <ExternalLink size={11} />
                                </button>
                              )}

                              {row.box_photos.map((photo, i) => (
                                <button
                                  key={`${row.id}-box-${i}`}
                                  type="button"
                                  onClick={() =>
                                    openFilePreview({
                                      url: photo.url,
                                      title: `Bom 3 Dispatch ${photo.is_video ? 'Video' : 'Photo'} #${i + 1}`,
                                      isImage: photo.is_image,
                                      isVideo: photo.is_video,
                                      ext: photo.ext,
                                    })
                                  }
                                  className="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                >
                                  {photo.is_video ? (
                                    <Video size={13} className="text-purple-600" />
                                  ) : (
                                    <ImageIcon size={13} className="text-slate-500" />
                                  )}
                                  <span>{photo.is_video ? 'Dispatch Video' : 'Dispatch Photo'} {i + 1}</span>
                                </button>
                              ))}
                            </div>

                            {/* Factory / Field / Receiving Trail */}
                            {(row.factory_verified_by_name || row.factory_remark || row.factory_reject_media.length > 0) && (
                              <div className="mt-3 rounded-xl border border-slate-100 bg-slate-50/80 p-2.5 text-xs">
                                <p className="font-bold text-slate-700">
                                  Factory Verification: {row.factory_verified_by_name || '-'}
                                  {row.factory_verified_at ? ` (${row.factory_verified_at})` : ''}
                                </p>
                                {row.factory_remark && (
                                  <p className="mt-0.5 text-slate-600">Remark: {row.factory_remark}</p>
                                )}
                                {row.factory_reject_media.length > 0 && (
                                  <div className="mt-1.5 flex flex-wrap gap-1.5">
                                    {row.factory_reject_media.map((m, idx) => (
                                      <button
                                        key={`${row.id}-rej-${idx}`}
                                        type="button"
                                        onClick={() =>
                                          openFilePreview({
                                            url: m.url,
                                            title: `Rejection Proof #${idx + 1}`,
                                            isVideo: m.is_video,
                                            isImage: m.is_image,
                                            ext: m.ext,
                                          })
                                        }
                                        className="inline-flex items-center gap-1 rounded-lg bg-purple-50 border border-purple-200 px-2.5 py-1 text-[11px] font-bold text-purple-700"
                                      >
                                        {m.is_video ? <Video size={12} /> : <ImageIcon size={12} />}
                                        <span>{m.is_video ? `View Video ${idx + 1}` : `View Image ${idx + 1}`}</span>
                                      </button>
                                    ))}
                                  </div>
                                )}
                              </div>
                            )}

                            {(row.field_dispatched_by_name || row.field_remark || row.field_photos.length > 0) && (
                              <div className="mt-2 rounded-xl border border-indigo-100 bg-indigo-50/50 p-2.5 text-xs">
                                <p className="font-bold text-indigo-900">
                                  Field Dispatch: {row.field_dispatched_by_name || '-'}
                                  {row.field_dispatched_at ? ` (${row.field_dispatched_at})` : ''}
                                </p>
                                {row.field_remark && (
                                  <p className="mt-0.5 text-indigo-800">Field Note: {row.field_remark}</p>
                                )}
                                {row.field_photos.length > 0 && (
                                  <div className="mt-1.5 flex flex-wrap gap-1.5">
                                    {row.field_photos.map((m, idx) => (
                                      <button
                                        key={`${row.id}-fld-${idx}`}
                                        type="button"
                                        onClick={() =>
                                          openFilePreview({
                                            url: m.url,
                                            title: `Field Check ${m.is_video ? 'Video' : 'Photo'} #${idx + 1}`,
                                            isImage: m.is_image,
                                            isVideo: m.is_video,
                                            ext: m.ext,
                                          })
                                        }
                                        className="inline-flex items-center gap-1 rounded-lg bg-white border border-indigo-200 px-2.5 py-1 text-[11px] font-semibold text-indigo-700"
                                      >
                                        {m.is_video ? (
                                          <Video size={12} className="text-purple-600" />
                                        ) : (
                                          <ImageIcon size={12} />
                                        )}
                                        <span>{m.is_video ? 'Field Video' : 'Field Photo'} {idx + 1}</span>
                                      </button>
                                    ))}
                                  </div>
                                )}
                              </div>
                            )}

                            {(row.received_by_name || row.received_remark) && (
                              <div className="mt-2 rounded-xl border border-emerald-100 bg-emerald-50/60 p-2.5 text-xs">
                                <p className="font-bold text-emerald-900">
                                  Site Receiving: {row.received_by_name || '-'}
                                  {row.received_at ? ` (${row.received_at})` : ''}
                                </p>
                                {row.received_remark && (
                                  <p className="mt-0.5 text-emerald-800">Note: {row.received_remark}</p>
                                )}
                              </div>
                            )}

                            {/* Inline BOM 3 Queries Thread (visible across all permitted tabs when expanded) */}
                            {(canStep6 || canStep7) && Array.isArray(row.queries) && row.queries.length > 0 && (
                              <div className="mt-3 rounded-xl border border-rose-200 bg-rose-50/70 p-2.5 space-y-2">
                                <div className="flex items-center justify-between text-[11px] font-bold text-rose-900 border-b border-rose-200/80 pb-1">
                                  <span className="flex items-center gap-1">
                                    <MessageSquare size={12} className="text-rose-600" />
                                    BOM 3 Queries ({row.queries.length})
                                  </span>
                                  {canStep7 && (
                                    <button
                                      type="button"
                                      onClick={() => setActiveStep('step7')}
                                      className="rounded bg-white px-2 py-0.5 text-[10px] font-bold text-emerald-700 border border-emerald-300 hover:bg-emerald-50 cursor-pointer"
                                    >
                                      Resolve Tab
                                    </button>
                                  )}
                                </div>
                                <div className="space-y-2 max-h-60 overflow-y-auto pr-0.5 text-xs">
                                  {row.queries.map((q) => {
                                    const qKind = getBom3FileKind(q.file_name || q.file_url);
                                    const qStatus = q.status || 'Pending';
                                    const isQResolved = qStatus === 'Resolved';
                                    const isRdReq = qStatus === 'Re-Dispatch Required';
                                    const isRdRec = qStatus === 'Re-Dispatch Received';
                                    const qCode = q.query_code || `BOM3-QRY-${String(q.id).padStart(5, '0')}`;
                                    const rd = q.linked_redispatch;
                                    const hasActiveRd = Boolean(rd && rd.status !== 'Rejected' && rd.status !== 'Reject' && rd.status !== 'Received');
                                    return (
                                      <div
                                        key={q.id}
                                        className={`rounded-lg border bg-white p-2.5 space-y-1.5 ${
                                          isQResolved
                                            ? 'border-emerald-300'
                                            : isRdReq
                                            ? 'border-purple-300'
                                            : isRdRec
                                            ? 'border-sky-300'
                                            : 'border-rose-200'
                                        }`}
                                      >
                                        <div className="flex items-center justify-between gap-2 text-[10px]">
                                          <div className="flex items-center gap-1.5 flex-wrap">
                                            <span className="rounded bg-slate-900 px-1.5 py-0.5 font-mono text-[10px] font-bold text-white">
                                              {qCode}
                                            </span>
                                            <span className="font-bold text-slate-800">{q.uploaded_by_name || 'Staff'}</span>
                                          </div>
                                          <div className="flex items-center gap-1.5">
                                            <span
                                              className={`rounded border px-1.5 py-0.5 text-[9px] font-bold uppercase ${getStatusBadgeStyle(qStatus)}`}
                                            >
                                              {isQResolved ? 'Final Resolved' : qStatus}
                                            </span>
                                            <span className="text-slate-400">{q.created_date || ''}</span>
                                          </div>
                                        </div>
                                        {q.query_type && (
                                          <span className="inline-block rounded-full bg-rose-100 border border-rose-200 px-2 py-0.5 text-[10px] font-bold text-rose-800">
                                            {q.query_type}
                                          </span>
                                        )}
                                        {(q.box_no || q.received_size || q.required_size || q.reason_of_requirement) && (
                                          <div className="grid grid-cols-1 sm:grid-cols-2 gap-1 bg-slate-50 rounded p-1.5 text-[11px] border border-slate-200">
                                            {q.box_no && (
                                              <div>
                                                <span className="text-slate-500 font-semibold">
                                                  {q.query_type === 'Validation Error / Additional Requirement' ? 'Box No / Area: ' : 'Box No: '}
                                                </span>
                                                <span className="font-bold text-slate-800">{q.box_no}</span>
                                              </div>
                                            )}
                                            {q.received_size && (
                                              <div>
                                                <span className="text-slate-500 font-semibold">Received Size: </span>
                                                <span className="font-bold text-slate-800">{q.received_size}</span>
                                              </div>
                                            )}
                                            {q.required_size && (
                                              <div>
                                                <span className="text-slate-500 font-semibold">Required Size: </span>
                                                <span className="font-bold text-slate-800">{q.required_size}</span>
                                              </div>
                                            )}
                                            {q.reason_of_requirement && (
                                              <div className="sm:col-span-2">
                                                <span className="text-slate-500 font-semibold">Reason: </span>
                                                <span className="font-bold text-slate-800">{q.reason_of_requirement}</span>
                                              </div>
                                            )}
                                          </div>
                                        )}
                                        <p className="text-slate-700 text-[11px]">
                                          <span className="font-semibold">Remarks:</span> {q.remarks}
                                        </p>
                                        {rd && (
                                          <div className="rounded-md border border-purple-200 bg-purple-50/70 px-2 py-1 text-[10px] text-purple-900">
                                            <span className="font-bold">{rd.file_name}:</span> {rd.status}
                                          </div>
                                        )}
                                        {Array.isArray(q.comments) && q.comments.length > 0 && (
                                          <div className="rounded-md border border-slate-200 bg-slate-50 p-1.5 space-y-1 text-[10px]">
                                            <div className="font-bold text-slate-700 uppercase">Comments &amp; Activity ({q.comments.length})</div>
                                            {q.comments.map((cm) => (
                                              <div key={cm.id} className="border-t border-dashed border-slate-200 pt-1">
                                                <div className="flex items-center justify-between gap-1">
                                                  <span className="font-bold text-slate-800">
                                                    {cm.comment_by_name || 'Staff'}{' '}
                                                    {cm.action_type && (
                                                      <span className="rounded bg-slate-200 px-1 py-0.5 text-[9px] text-slate-700">{cm.action_type}</span>
                                                    )}
                                                  </span>
                                                  <span className="text-slate-400">{cm.created_at}</span>
                                                </div>
                                                <p className="text-slate-700">{cm.comment_text}</p>
                                              </div>
                                            ))}
                                          </div>
                                        )}
                                        <div className="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                                          <div className="flex flex-wrap items-center gap-1.5">
                                            {q.file_url && (
                                              <button
                                                type="button"
                                                onClick={() =>
                                                  openFilePreview({
                                                    url: q.file_url!,
                                                    title: q.file_name || 'Query Attachment',
                                                    isVideo: qKind === 'video',
                                                    isImage: qKind === 'image',
                                                    ext: q.file_name?.split('.').pop(),
                                                  })
                                                }
                                                className="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] font-bold text-blue-700 cursor-pointer"
                                              >
                                                {qKind === 'video' ? <Video size={11} className="text-purple-600" /> : qKind === 'pdf' ? <FileText size={11} /> : <ImageIcon size={11} />}
                                                <span>{qKind === 'video' ? 'View Video' : qKind === 'pdf' ? 'View PDF' : 'View Photo'}</span>
                                              </button>
                                            )}
                                            {!isQResolved && (canStep6 || canStep7) && (
                                              <button
                                                type="button"
                                                onClick={() => openCommentQueryModal(q)}
                                                className="inline-flex items-center gap-1 rounded-md border border-slate-300 bg-white px-2 py-1 text-[10px] font-bold text-slate-700 hover:bg-slate-50 cursor-pointer"
                                              >
                                                <MessageSquare size={10} />
                                                <span>+ Add Comment</span>
                                              </button>
                                            )}
                                            {!isQResolved && isRdReq && !hasActiveRd && (perms?.is_admin || perms?.step1_upload) && (
                                              <button
                                                type="button"
                                                onClick={() => openRedispatchModal(q)}
                                                className="inline-flex items-center gap-1 rounded-md bg-purple-600 px-2 py-1 text-[10px] font-bold text-white hover:bg-purple-700 cursor-pointer"
                                              >
                                                <Upload size={10} />
                                                <span>Upload Re-Dispatch</span>
                                              </button>
                                            )}
                                          </div>

                                          {!isQResolved && canStep7 && (
                                            <button
                                              type="button"
                                              onClick={() => openResolveQueryModal(q)}
                                              className="inline-flex items-center gap-1 rounded-md bg-emerald-600 px-2.5 py-1 text-[10px] font-bold text-white hover:bg-emerald-700 cursor-pointer"
                                            >
                                              <CheckCircle2 size={11} />
                                              <span>Resolve / Re-Dispatch</span>
                                            </button>
                                          )}
                                        </div>
                                        {isQResolved && (
                                          <div className="border-t border-dashed border-emerald-300 pt-1 text-[11px] text-emerald-900">
                                            {q.resolve_remarks && <p><strong>Final Comment:</strong> {q.resolve_remarks}</p>}
                                            <p className="text-[10px] text-emerald-700">
                                              Resolved by {q.resolved_by_name || 'Staff'} {q.resolved_at ? `(${q.resolved_at})` : ''}
                                            </p>
                                          </div>
                                        )}
                                      </div>
                                    );
                                  })}
                                </div>
                              </div>
                            )}

                            {/* UNIFIED PERMITTED ACTION BUTTONS (available directly in expanded card & via tabs) */}
                            <div className="mt-3.5 border-t border-slate-100 pt-3 space-y-2">
                              {/* Step 2: Factory Verification */}
                              {canStep2 && (row.status === 'Pending' || activeStep === 'step2') && (
                                <div className="flex flex-wrap items-center gap-2">
                                  {row.status === 'Pending' ? (
                                    <>
                                      <button
                                        type="button"
                                        onClick={() => {
                                          setAcceptTarget(row);
                                          setAcceptRemark('');
                                        }}
                                        className="inline-flex min-h-[38px] flex-1 items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-2 text-xs font-bold text-white hover:bg-emerald-700 cursor-pointer"
                                      >
                                        <CheckCircle2 size={14} />
                                        <span>Accept / Verify</span>
                                      </button>
                                      <button
                                        type="button"
                                        onClick={() => openRejectModal(row)}
                                        className="inline-flex min-h-[38px] flex-1 items-center justify-center gap-1.5 rounded-xl bg-rose-600 px-3 py-2 text-xs font-bold text-white hover:bg-rose-700 cursor-pointer"
                                      >
                                        <XCircle size={14} />
                                        <span>Reject</span>
                                      </button>
                                    </>
                                  ) : row.status === 'Rejected' ? (
                                    <span className="inline-flex items-center gap-1.5 rounded-xl bg-red-50 px-3 py-2 text-xs font-bold text-red-700 border border-red-200">
                                      <Lock size={13} />
                                      Rejected — Actions Locked (Re-upload required on Web CRM)
                                    </span>
                                  ) : (
                                    <span className="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-700">
                                      <ShieldCheck size={14} />
                                      Factory Verified ({row.status})
                                    </span>
                                  )}
                                </div>
                              )}

                              {/* Step 3: Field Dispatch Check */}
                              {canStep3 && (row.status === 'Factory Dispatched' || activeStep === 'step3') && (
                                <div className="flex flex-wrap items-center gap-2">
                                  {row.status === 'Factory Dispatched' ? (
                                    <button
                                      type="button"
                                      onClick={() => openFieldDispatchModal(row)}
                                      className="inline-flex min-h-[38px] w-full items-center justify-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-700 cursor-pointer"
                                    >
                                      <Truck size={14} />
                                      <span>Field Dispatch Check &amp; Upload Photos</span>
                                    </button>
                                  ) : row.status === 'Pending' ? (
                                    <span className="text-xs font-medium text-slate-500">
                                      Waiting for Step 2 (Factory Dispatcher Verification).
                                    </span>
                                  ) : row.status === 'Rejected' ? (
                                    <span className="inline-flex items-center gap-1.5 text-xs font-bold text-red-600">
                                      <Lock size={13} /> Rejected in Factory
                                    </span>
                                  ) : (
                                    <span className="inline-flex items-center gap-1.5 rounded-xl bg-indigo-50 px-3 py-2 text-xs font-bold text-indigo-700">
                                      <FileCheck2 size={14} />
                                      Field Check Completed ({row.status})
                                    </span>
                                  )}
                                </div>
                              )}

                              {/* Step 4: Site Receiving / Short Material Request */}
                              {canStep4 && (canRaiseBom3QueryNow || activeStep === 'step4') && (
                                <div className="flex flex-wrap items-center gap-2">
                                  {row.status === 'Field Dispatched' && (
                                    <>
                                      <button
                                        type="button"
                                        onClick={() => {
                                          setReceiveTarget(row);
                                          setReceiveRemark('');
                                        }}
                                        className="inline-flex min-h-[38px] flex-1 items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-2 text-xs font-bold text-white hover:bg-emerald-700 cursor-pointer"
                                      >
                                        <CheckCircle2 size={14} />
                                        <span>Received (All OK)</span>
                                      </button>
                                      <button
                                        type="button"
                                        onClick={() => openShortMaterialModal(row)}
                                        className="inline-flex min-h-[38px] flex-1 items-center justify-center gap-1.5 rounded-xl bg-amber-600 px-3 py-2 text-xs font-bold text-white hover:bg-amber-700 cursor-pointer"
                                      >
                                        <AlertTriangle size={14} />
                                        <span>Short Material Request</span>
                                      </button>
                                    </>
                                  )}
                                  {(row.status === 'Received' ||
                                    row.status === 'Short Material Request' ||
                                    row.status === 'Pendency Reported') && (
                                    <button
                                      type="button"
                                      onClick={() => openShortMaterialModal(row)}
                                      className="inline-flex min-h-[38px] w-full items-center justify-center gap-1.5 rounded-xl bg-amber-600 px-4 py-2 text-xs font-bold text-white hover:bg-amber-700 cursor-pointer"
                                    >
                                      <Plus size={14} />
                                      <span>Add Short Material Request</span>
                                    </button>
                                  )}
                                  {(row.status === 'Pending' || row.status === 'Factory Dispatched' || row.status === 'Rejected') && activeStep === 'step4' && (
                                    <span className="text-xs font-medium text-slate-500">
                                      {row.status === 'Rejected'
                                        ? 'Rejected at Factory'
                                        : 'Available after Field Dispatch check.'}
                                    </span>
                                  )}
                                </div>
                              )}

                              {/* Step 6: Raise BOM 3 Item Query (always available inside card when permitted & ready) */}
                              {canStep6 && (canRaiseBom3QueryNow || activeStep === 'step6') && (
                                <div>
                                  {canRaiseBom3QueryNow ? (
                                    <button
                                      type="button"
                                      onClick={() => openRaiseQueryModal(row)}
                                      className="inline-flex min-h-[38px] w-full items-center justify-center gap-1.5 rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700 cursor-pointer"
                                    >
                                      <MessageSquare size={14} />
                                      <span>Raise Query</span>
                                    </button>
                                  ) : (
                                    <span className="text-xs font-medium text-slate-500">
                                      Raise Query is available after Field Dispatch.
                                    </span>
                                  )}
                                </div>
                              )}
                            </div>
                          </div>
                        )}
                      </div>
                    );
                  })}
                </div>
              )}
            </>
          )}

          {/* STEP 5: Short Material Item List */}
          {!loading && !errorMsg && activeStep === 'step5' && (
            <div className="space-y-3">
              <div className="flex items-center justify-between gap-2 rounded-2xl border border-slate-200 bg-white px-3.5 py-2.5">
                <div className="flex items-center gap-1.5 text-xs font-bold text-slate-800">
                  <ClipboardList size={15} className="text-rose-600" />
                  <span>Short Material Item List</span>
                </div>
                <div className="flex gap-1">
                  {(['all', 'Pending', 'Resolved'] as const).map((f) => (
                    <button
                      key={f}
                      type="button"
                      onClick={() => setStep5Filter(f)}
                      className={`rounded-lg px-2.5 py-1 text-[11px] font-bold ${
                        step5Filter === f
                          ? 'bg-slate-900 text-white'
                          : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                      }`}
                    >
                      {f === 'all' ? 'All' : f}
                    </button>
                  ))}
                </div>
              </div>

              {filteredPendencyList.length === 0 ? (
                <div className="rounded-2xl border border-slate-200 bg-white p-6 text-center">
                  <CheckCircle2 size={24} className="mx-auto mb-2 text-emerald-500" />
                  <p className="text-sm font-bold text-slate-800">No Short Material Items Found</p>
                  <p className="mt-1 text-xs text-slate-500">
                    All BOM 3 dispatches in this view have no matching Short Material records.
                  </p>
                </div>
              ) : (
                filteredPendencyList.map((item) => {
                  const isExpanded = expandedPendencyIds.has(item.id);
                  return (
                    <div
                      key={item.id}
                      className={`rounded-2xl border shadow-xs overflow-hidden ${
                        item.status === 'Pending'
                          ? 'border-rose-200 bg-rose-50/40'
                          : 'border-slate-200 bg-white'
                      }`}
                    >
                      <button
                        type="button"
                        aria-expanded={isExpanded}
                        onClick={() => togglePendencyExpand(item.id)}
                        className="w-full p-3.5 text-left flex items-center justify-between gap-2.5 hover:bg-slate-50/70 transition-colors cursor-pointer"
                      >
                        <div className="min-w-0 flex-1">
                          <div className="flex flex-wrap items-center gap-1.5">
                            <p className="text-sm font-bold text-slate-900 break-words">{item.item_name}</p>
                            <span className="text-[11px] font-semibold text-blue-700">Qty: {item.qty}</span>
                          </div>
                          <div className="mt-0.5 flex flex-wrap items-center gap-1.5 text-[11px]">
                            <span className="font-semibold text-slate-700">{item.client_name}</span>
                            <span className="inline-flex items-center rounded bg-blue-50 border border-blue-200 px-1.5 py-0.5 font-mono text-[10px] font-bold text-blue-700">
                              {item.client_sr_id && item.client_sr_id !== '-' ? item.client_sr_id : `HC${item.client_id}`}
                            </span>
                          </div>
                        </div>
                        <div className="flex items-center gap-2 shrink-0">
                          <span
                            className={`rounded-full border px-2.5 py-0.5 text-[10px] font-bold ${getStatusBadgeStyle(item.status)}`}
                          >
                            {item.status}
                          </span>
                          <ChevronDown
                            size={16}
                            className={`text-slate-400 transition-transform duration-200 ${isExpanded ? 'rotate-180 text-slate-700' : ''}`}
                          />
                        </div>
                      </button>

                      {isExpanded && (
                        <div className="border-t border-slate-100 p-4 pt-3">
                          <div className="space-y-1 rounded-xl bg-white/80 p-2.5 text-xs border border-slate-100">
                            <div className="space-y-1 text-slate-700">
                              <p className="text-[11px] flex items-start gap-1">
                                <User size={12} className="text-blue-600 shrink-0 mt-0.5" />
                                <span><span className="font-semibold">PM:</span> {item.project_manager || '-'}</span>
                              </p>
                              <p className="text-[11px] text-slate-500 flex items-start gap-1">
                                <MapPin size={12} className="text-rose-500 shrink-0 mt-0.5" />
                                <span className="break-words"><span className="font-semibold text-slate-600">Address:</span> {item.client_address || '-'}</span>
                              </p>
                            </div>
                            <p className="text-slate-700">
                              <span className="font-semibold">BOM 3 Dispatch File:</span> {item.dispatch_file_name || '-'}
                            </p>
                            {item.remark && (
                              <p className="text-slate-600">
                                <span className="font-semibold">Remarks:</span> {item.remark}
                              </p>
                            )}
                            <p className="text-[11px] text-slate-500">
                              Reported by {item.reported_by_name || '-'} {item.reported_at ? `on ${item.reported_at}` : ''}
                            </p>
                            {item.status === 'Resolved' && item.resolved_by_name && (
                              <p className="text-[11px] text-emerald-700 font-semibold">
                                Resolved by {item.resolved_by_name} {item.resolved_at ? `on ${item.resolved_at}` : ''}
                              </p>
                            )}
                          </div>

                          {item.status === 'Pending' && perms?.can_resolve_short_material && (
                            <button
                              type="button"
                              disabled={submitting}
                              onClick={() => handleResolveItem(item)}
                              className="mt-3 inline-flex min-h-[38px] w-full items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-2 text-xs font-bold text-white hover:bg-emerald-700 disabled:opacity-50"
                            >
                              <CheckCircle2 size={14} />
                              <span>Mark Resolved</span>
                            </button>
                          )}
                        </div>
                      )}
                    </div>
                  );
                })
              )}
            </div>
          )}

          {/* STEP 7: Resolve BOM 3 Item Queries */}
          {!loading && !errorMsg && activeStep === 'step7' && (
            <div className="space-y-3">
              {pendingRedispatchQueries.length > 0 && (perms?.is_admin || perms?.step1_upload) && (
                <div className="rounded-2xl border border-purple-200 bg-purple-50 p-3 space-y-2">
                  <div className="flex items-center gap-1.5 text-xs font-bold text-purple-900">
                    <RotateCcw size={14} className="text-purple-700" />
                    <span>Pending Re-Dispatch Uploads ({pendingRedispatchQueries.length})</span>
                  </div>
                  <div className="flex flex-wrap gap-1.5">
                    {pendingRedispatchQueries.map((pq) => {
                      const qc = pq.query_code || `BOM3-QRY-${String(pq.id).padStart(5, '0')}`;
                      return (
                        <button
                          key={`rd-banner-${pq.id}`}
                          type="button"
                          onClick={() => openRedispatchModal(pq)}
                          className="inline-flex items-center gap-1 rounded-xl bg-purple-600 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-purple-700 cursor-pointer"
                        >
                          <Upload size={12} />
                          <span>Upload Re-Dispatch: {qc} ({pq.client_name})</span>
                        </button>
                      );
                    })}
                  </div>
                </div>
              )}

              <div className="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-slate-200 bg-white px-3.5 py-2.5">
                <div className="flex items-center gap-1.5 text-xs font-bold text-slate-800">
                  <MessageSquare size={15} className="text-emerald-600" />
                  <span>Resolve BOM 3 Queries</span>
                </div>
                <div className="flex flex-wrap gap-1">
                  {(['all', 'Pending', 'Re-Dispatch Required', 'Re-Dispatch Received', 'Resolved'] as const).map((f) => (
                    <button
                      key={f}
                      type="button"
                      onClick={() => setStep7Filter(f)}
                      className={`rounded-lg px-2 py-1 text-[10px] font-bold ${
                        step7Filter === f
                          ? 'bg-slate-900 text-white'
                          : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                      }`}
                    >
                      {f === 'all' ? 'All' : f}
                    </button>
                  ))}
                </div>
              </div>

              {filteredQueriesList.length === 0 ? (
                <div className="rounded-2xl border border-slate-200 bg-white p-6 text-center">
                  <CheckCircle2 size={24} className="mx-auto mb-2 text-emerald-500" />
                  <p className="text-sm font-bold text-slate-800">No BOM 3 Queries Found</p>
                  <p className="mt-1 text-xs text-slate-500">
                    No raised BOM 3 dispatch queries match the current filter.
                  </p>
                </div>
              ) : (
                filteredQueriesList.map((q) => {
                  const qStatus = q.status || 'Pending';
                  const isQResolved = qStatus === 'Resolved';
                  const isRdReq = qStatus === 'Re-Dispatch Required';
                  const isRdRec = qStatus === 'Re-Dispatch Received';
                  const qCode = q.query_code || `BOM3-QRY-${String(q.id).padStart(5, '0')}`;
                  const rd = q.linked_redispatch;
                  const hasActiveRd = Boolean(rd && rd.status !== 'Rejected' && rd.status !== 'Reject' && rd.status !== 'Received');
                  const qKind = getBom3FileKind(q.file_name || q.file_url);
                  const isExpanded = expandedResolveQueryIds.has(q.id);
                  return (
                    <div
                      key={q.id}
                      className={`rounded-2xl border shadow-xs overflow-hidden ${
                        isQResolved
                          ? 'border-emerald-200 bg-white'
                          : isRdReq
                          ? 'border-purple-200 bg-purple-50/30'
                          : isRdRec
                          ? 'border-sky-200 bg-sky-50/30'
                          : 'border-rose-200 bg-rose-50/30'
                      }`}
                    >
                      <button
                        type="button"
                        aria-expanded={isExpanded}
                        onClick={() => toggleResolveQueryExpand(q.id)}
                        className="w-full p-3.5 text-left flex items-center justify-between gap-2.5 hover:bg-slate-50/70 transition-colors cursor-pointer"
                      >
                        <div className="min-w-0 flex-1 space-y-1">
                          <div className="flex flex-wrap items-center gap-1.5">
                            <span className="inline-flex items-center rounded bg-slate-900 px-1.5 py-0.5 font-mono text-[10px] font-bold text-white">
                              {qCode}
                            </span>
                            <span className="text-sm font-bold text-slate-900 break-words">
                              {q.dispatch_file_name || `BOM 3 #${q.bom3_dispatch_id}`}
                            </span>
                            {q.query_type && (
                              <span className="rounded-full bg-rose-100 border border-rose-200 px-2 py-0.5 text-[10px] font-bold text-rose-800">
                                {q.query_type}
                              </span>
                            )}
                          </div>
                          <div className="flex flex-wrap items-center gap-1.5 text-[11px]">
                            <span className="font-bold text-slate-700">{q.client_name || 'Client'}</span>
                            <span className="inline-flex items-center rounded bg-blue-50 border border-blue-200 px-1.5 py-0.5 font-mono text-[10px] font-bold text-blue-700">
                              {q.client_sr_id && q.client_sr_id !== '-' ? q.client_sr_id : `HC${q.client_id}`}
                            </span>
                            {Array.isArray(q.comments) && q.comments.length > 0 && (
                              <span className="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">
                                {q.comments.length} comment{q.comments.length > 1 ? 's' : ''}
                              </span>
                            )}
                          </div>
                        </div>
                        <div className="flex items-center gap-2 shrink-0">
                          <span
                            className={`rounded-full border px-2.5 py-0.5 text-[10px] font-bold ${getStatusBadgeStyle(qStatus)}`}
                          >
                            {isQResolved ? 'Final Resolved' : qStatus}
                          </span>
                          <ChevronDown
                            size={16}
                            className={`text-slate-400 transition-transform duration-200 ${isExpanded ? 'rotate-180 text-slate-700' : ''}`}
                          />
                        </div>
                      </button>

                      {isExpanded && (
                        <div className="border-t border-slate-100 p-4 pt-3 space-y-2.5">
                          <div className="space-y-0.5 text-[11px]">
                            <p className="text-slate-700 flex items-start gap-1">
                              <User size={12} className="text-blue-600 shrink-0 mt-0.5" />
                              <span><span className="font-semibold">PM:</span> {q.project_manager || '-'}</span>
                            </p>
                            <p className="text-slate-500 flex items-start gap-1">
                              <MapPin size={12} className="text-rose-500 shrink-0 mt-0.5" />
                              <span className="break-words"><span className="font-semibold text-slate-600">Address:</span> {q.client_address || '-'}</span>
                            </p>
                          </div>

                          <div className="rounded-xl bg-slate-50 border border-slate-200 p-2.5 space-y-1 text-xs">
                            {(q.box_no || q.received_size || q.required_size || q.reason_of_requirement) && (
                              <div className="grid grid-cols-1 sm:grid-cols-2 gap-1 text-[11px] pb-1 border-b border-slate-200">
                                {q.box_no && (
                                  <div>
                                    <span className="text-slate-500 font-semibold">
                                      {q.query_type === 'Validation Error / Additional Requirement' ? 'Box No / Area: ' : 'Box No: '}
                                    </span>
                                    <span className="font-bold text-slate-800">{q.box_no}</span>
                                  </div>
                                )}
                                {q.received_size && (
                                  <div>
                                    <span className="text-slate-500 font-semibold">Received Size: </span>
                                    <span className="font-bold text-slate-800">{q.received_size}</span>
                                  </div>
                                )}
                                {q.required_size && (
                                  <div>
                                    <span className="text-slate-500 font-semibold">Required Size: </span>
                                    <span className="font-bold text-slate-800">{q.required_size}</span>
                                  </div>
                                )}
                                {q.reason_of_requirement && (
                                  <div className="sm:col-span-2">
                                    <span className="text-slate-500 font-semibold">Reason: </span>
                                    <span className="font-bold text-slate-800">{q.reason_of_requirement}</span>
                                  </div>
                                )}
                              </div>
                            )}
                            <p className="text-slate-800">
                              <strong>Remarks:</strong> {q.remarks}
                            </p>
                            <p className="text-[11px] text-slate-500">
                              Raised by {q.uploaded_by_name || 'Staff'} {q.created_date ? `on ${q.created_date}` : ''}
                            </p>
                            {q.file_url && (
                              <button
                                type="button"
                                onClick={() =>
                                  openFilePreview({
                                    url: q.file_url!,
                                    title: q.file_name || 'Query Proof',
                                    isVideo: qKind === 'video',
                                    isImage: qKind === 'image',
                                    ext: q.file_name?.split('.').pop(),
                                  })
                                }
                                className="mt-1 inline-flex items-center gap-1 rounded-lg border border-blue-200 bg-white px-2.5 py-1 text-[11px] font-bold text-blue-700"
                              >
                                {qKind === 'video' ? <Video size={12} className="text-purple-600" /> : qKind === 'pdf' ? <FileText size={12} /> : <ImageIcon size={12} />}
                                <span>{qKind === 'video' ? 'View Query Video' : qKind === 'pdf' ? 'View Query PDF' : 'View Query Image'}</span>
                              </button>
                            )}
                          </div>

                          {rd && (
                            <div className="rounded-xl border border-purple-200 bg-purple-50/70 p-2.5 text-xs space-y-1">
                              <div className="flex items-center justify-between gap-2">
                                <span className="font-bold text-purple-900">{rd.file_name}</span>
                                <span className={`rounded-full border px-2 py-0.5 text-[10px] font-bold ${getStatusBadgeStyle(rd.status)}`}>
                                  {rd.status}
                                </span>
                              </div>
                              <p className="text-[10px] text-purple-800">
                                Packets: {rd.no_of_box || '-'} {rd.created_at ? `• Created ${rd.created_at}` : ''}
                              </p>
                            </div>
                          )}

                          {Array.isArray(q.comments) && q.comments.length > 0 && (
                            <div className="rounded-xl border border-slate-200 bg-slate-50 p-2.5 space-y-1.5 text-xs">
                              <div className="text-[11px] font-bold uppercase text-slate-700">
                                Comments &amp; Activity ({q.comments.length})
                              </div>
                              <div className="space-y-1.5 max-h-48 overflow-y-auto pr-0.5">
                                {q.comments.map((cm) => (
                                  <div key={cm.id} className="border-t border-dashed border-slate-200 pt-1.5 text-[11px]">
                                    <div className="flex items-center justify-between gap-2">
                                      <span className="font-bold text-slate-800">
                                        {cm.comment_by_name || 'Staff'}{' '}
                                        {cm.action_type && (
                                          <span className="rounded bg-slate-200 px-1.5 py-0.5 text-[9px] text-slate-700">
                                            {cm.action_type}
                                          </span>
                                        )}
                                      </span>
                                      <span className="text-[10px] text-slate-400">{cm.created_at}</span>
                                    </div>
                                    <p className="text-slate-700 mt-0.5">{cm.comment_text}</p>
                                    {Array.isArray(cm.media) && cm.media.length > 0 && (
                                      <div className="flex flex-wrap gap-1 mt-1">
                                        {cm.media.map((m, mIdx) => (
                                          <button
                                            key={`${cm.id}-m-${mIdx}`}
                                            type="button"
                                            onClick={() =>
                                              openFilePreview({
                                                url: m.url,
                                                title: m.fileName || `Attachment ${mIdx + 1}`,
                                                isVideo: m.is_video,
                                                isImage: m.is_image,
                                                ext: m.ext,
                                              })
                                            }
                                            className="inline-flex items-center gap-1 rounded border border-slate-300 bg-white px-2 py-0.5 text-[10px] font-bold text-slate-700"
                                          >
                                            {m.is_video ? <Video size={10} className="text-purple-600" /> : <ImageIcon size={10} />}
                                            <span>{m.fileName || `Proof ${mIdx + 1}`}</span>
                                          </button>
                                        ))}
                                      </div>
                                    )}
                                  </div>
                                ))}
                              </div>
                            </div>
                          )}

                          {isQResolved && (
                            <div className="rounded-xl border border-emerald-200 bg-emerald-50/70 p-2.5 text-xs space-y-1.5">
                              <p className="font-bold text-emerald-900">
                                Final Resolution Comment: <span className="font-normal">{q.resolve_remarks}</span>
                              </p>
                              <p className="text-[11px] text-emerald-700">
                                Resolved by {q.resolved_by_name || 'Staff'} {q.resolved_at ? `on ${q.resolved_at}` : ''}
                              </p>
                              {Array.isArray(q.resolve_media) && q.resolve_media.length > 0 && (
                                <div className="flex flex-wrap gap-1.5 pt-1">
                                  {q.resolve_media.map((m, idx) => (
                                    <button
                                      key={`${q.id}-rm-${idx}`}
                                      type="button"
                                      onClick={() =>
                                        openFilePreview({
                                          url: m.url,
                                          title: m.fileName || `Resolution Proof #${idx + 1}`,
                                          isVideo: m.is_video,
                                          isImage: m.is_image,
                                          ext: m.ext,
                                        })
                                      }
                                      className="inline-flex items-center gap-1 rounded-lg border border-emerald-300 bg-white px-2 py-1 text-[10px] font-bold text-emerald-800"
                                    >
                                      {m.is_video ? <Video size={11} className="text-purple-600" /> : <ImageIcon size={11} />}
                                      <span>{m.fileName || `Proof ${idx + 1}`}</span>
                                    </button>
                                  ))}
                                </div>
                              )}
                            </div>
                          )}

                          {!isQResolved && (
                            <div className="space-y-2 pt-1">
                              <div className="flex flex-wrap gap-2">
                                <button
                                  type="button"
                                  onClick={() => openCommentQueryModal(q)}
                                  className="inline-flex min-h-[36px] flex-1 items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold text-slate-800 hover:bg-slate-50 cursor-pointer"
                                >
                                  <MessageSquare size={13} />
                                  <span>+ Add Comment</span>
                                </button>
                                {isRdReq && !hasActiveRd && (perms?.is_admin || perms?.step1_upload) && (
                                  <button
                                    type="button"
                                    onClick={() => openRedispatchModal(q)}
                                    className="inline-flex min-h-[36px] flex-1 items-center justify-center gap-1.5 rounded-xl bg-purple-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-purple-700 cursor-pointer"
                                  >
                                    <Upload size={13} />
                                    <span>Upload Re-Dispatch</span>
                                  </button>
                                )}
                              </div>
                              {(perms?.is_admin || perms?.step7_resolve_query) && (
                                <button
                                  type="button"
                                  onClick={() => openResolveQueryModal(q)}
                                  className="inline-flex min-h-[38px] w-full items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-2 text-xs font-bold text-white hover:bg-emerald-700 cursor-pointer"
                                >
                                  <CheckCircle2 size={14} />
                                  <span>Resolve / Re-Dispatch</span>
                                </button>
                              )}
                            </div>
                          )}
                        </div>
                      )}
                    </div>
                  );
                })
              )}
            </div>
          )}
        </>
      )}

      {/* MODAL: Preview Image / Video */}
      <NativeModalDialog
        open={Boolean(previewMedia)}
        onClose={() => setPreviewMedia(null)}
        titleId={previewTitleId}
        allowBackdropDismiss
        maxWidthClass="max-w-2xl"
      >
        {previewMedia && (
          <>
            <div className="flex items-center justify-between border-b border-slate-200 px-4 py-3">
              <h1 id={previewTitleId} className="text-sm font-bold text-slate-900 truncate">
                {previewMedia.title}
              </h1>
              <button
                type="button"
                onClick={() => setPreviewMedia(null)}
                aria-label="Close preview"
                className="rounded-lg p-1 text-slate-500 hover:bg-slate-100"
              >
                <X size={18} />
              </button>
            </div>
            <div className="bg-slate-950 p-3 flex items-center justify-center overflow-auto max-h-[70vh]">
              {previewMedia.type === 'video' ? (
                <video src={previewMedia.url} controls autoPlay className="max-h-[65vh] w-full rounded-lg" />
              ) : (
                <img src={previewMedia.url} alt={previewMedia.title} className="max-h-[65vh] w-auto rounded-lg object-contain" />
              )}
            </div>
          </>
        )}
      </NativeModalDialog>

      {/* MODAL: Step 2A Factory Accept */}
      <NativeModalDialog
        open={Boolean(acceptTarget)}
        onClose={() => !submitting && setAcceptTarget(null)}
        titleId={acceptTitleId}
      >
        {acceptTarget && (
          <form onSubmit={handleConfirmAccept}>
            <div className="flex items-center justify-between bg-emerald-600 px-4 py-3 text-white">
              <h1 id={acceptTitleId} className="text-sm font-bold">
                Factory Accept / Verify
              </h1>
              <button
                type="button"
                disabled={submitting}
                onClick={() => setAcceptTarget(null)}
                aria-label="Close dialog"
                className="rounded-lg p-1 text-white/90 hover:bg-white/10"
              >
                <X size={18} />
              </button>
            </div>
            <div className="space-y-3 p-4">
              <p className="text-xs text-slate-600">
                Verify <span className="font-bold text-slate-900">{acceptTarget.file_name}</span> and move status to{' '}
                <span className="font-bold text-blue-700">Factory Dispatched</span>?
              </p>
              <div>
                <label className="mb-1 block text-xs font-bold text-slate-700">Factory Verification Remark (Optional)</label>
                <textarea
                  rows={3}
                  autoFocus
                  value={acceptRemark}
                  onChange={(e) => setAcceptRemark(e.target.value)}
                  placeholder="Enter any factory dispatch verification note..."
                  className="w-full rounded-xl border border-slate-200 p-2.5 text-xs focus:border-emerald-500 focus:outline-none"
                />
              </div>
              <div className="flex justify-end gap-2 pt-2">
                <button
                  type="button"
                  disabled={submitting}
                  onClick={() => setAcceptTarget(null)}
                  className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  disabled={submitting}
                  className="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700 disabled:opacity-50"
                >
                  <CheckCircle2 size={14} />
                  <span>{submitting ? 'Verifying...' : 'Confirm Accept / Verify'}</span>
                </button>
              </div>
            </div>
          </form>
        )}
      </NativeModalDialog>

      {/* MODAL: Step 2B Factory Reject (Upload Image/Video with Progress Bar BEFORE enabling Reject) */}
      <NativeModalDialog
        open={Boolean(rejectTarget)}
        onClose={() => !rejectUploading && !submitting && setRejectTarget(null)}
        titleId={rejectTitleId}
      >
        {rejectTarget && (
          <form onSubmit={handleConfirmReject}>
            <div className="flex items-center justify-between bg-rose-600 px-4 py-3 text-white">
              <h1 id={rejectTitleId} className="text-sm font-bold">
                Reject BOM 3 Dispatch File
              </h1>
              <button
                type="button"
                disabled={rejectUploading || submitting}
                onClick={() => setRejectTarget(null)}
                aria-label="Close dialog"
                className="rounded-lg p-1 text-white/90 hover:bg-white/10"
              >
                <X size={18} />
              </button>
            </div>
            <div className="space-y-3 p-4 overflow-y-auto max-h-[75vh]">
              <p className="text-xs text-slate-700">
                File: <span className="font-bold text-slate-900">{rejectTarget.file_name}</span>
              </p>

              <div>
                <label className="mb-1 block text-xs font-bold text-slate-700">
                  Rejection Reason <span className="text-rose-600">*</span>
                </label>
                <textarea
                  rows={3}
                  required
                  autoFocus
                  value={rejectRemark}
                  onChange={(e) => setRejectRemark(e.target.value)}
                  placeholder="Enter reason for rejecting this dispatch file..."
                  className="w-full rounded-xl border border-slate-200 p-2.5 text-xs focus:border-rose-500 focus:outline-none"
                />
              </div>

              <div>
                <label className="mb-1 block text-xs font-bold text-slate-700">
                  Upload Rejection Proof (Image or Video) <span className="text-rose-600">*</span>
                </label>
                <input
                  type="file"
                  accept="image/*,video/*"
                  multiple
                  disabled={rejectUploading || submitting}
                  onChange={(e) => handleRejectFileSelect(e.target.files)}
                  className="block w-full rounded-xl border border-slate-200 bg-slate-50 p-2 text-xs text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white"
                />
                <p className="mt-1 text-[11px] text-slate-500">
                  Allowed: JPG, PNG, GIF, WEBP, MP4, MOV, WEBM, AVI, MKV. Wait for upload confirmation to enable Reject File.
                </p>
              </div>

              {/* Upload Progress Bar */}
              {(rejectUploading || rejectProgress > 0 || rejectUploadError) && (
                <div className="rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-1.5">
                  <div className="flex items-center justify-between text-[11px] font-bold">
                    <span className={rejectUploadError ? 'text-rose-600' : rejectUploadedMedia.length > 0 ? 'text-emerald-700' : 'text-blue-700'}>
                      {rejectUploadError ? 'Upload Failed' : rejectUploadedMedia.length > 0 ? 'Uploaded & Verified' : 'Uploading to Server...'}
                    </span>
                    <span className="text-slate-600">{rejectProgress}%</span>
                  </div>
                  <div className="h-2.5 w-full overflow-hidden rounded-full bg-slate-200">
                    <div
                      className={`h-full transition-all duration-150 ${
                        rejectUploadError ? 'bg-rose-500' : rejectUploadedMedia.length > 0 ? 'bg-emerald-500' : 'bg-blue-600'
                      }`}
                      style={{ width: `${rejectProgress}%` }}
                    />
                  </div>
                  <p className="text-[11px] text-slate-600">
                    {rejectUploadError || rejectProgressMeta}
                  </p>
                </div>
              )}

              <div className="flex justify-end gap-2 pt-2">
                <button
                  type="button"
                  disabled={rejectUploading || submitting}
                  onClick={() => setRejectTarget(null)}
                  className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  disabled={rejectUploading || submitting || rejectUploadedMedia.length === 0 || !rejectRemark.trim()}
                  className="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-45"
                >
                  <XCircle size={14} />
                  <span>{submitting ? 'Rejecting...' : 'Reject File'}</span>
                </button>
              </div>
            </div>
          </form>
        )}
      </NativeModalDialog>

      {/* MODAL: Step 3 Field Dispatch Check */}
      <NativeModalDialog
        open={Boolean(fieldTarget)}
        onClose={() => !submitting && setFieldTarget(null)}
        titleId={fieldTitleId}
      >
        {fieldTarget && (
          <form onSubmit={handleConfirmFieldDispatch}>
            <div className="flex items-center justify-between bg-indigo-600 px-4 py-3 text-white">
              <h1 id={fieldTitleId} className="text-sm font-bold">
                Step 3: Field Dispatch Check
              </h1>
              <button
                type="button"
                disabled={submitting}
                onClick={() => setFieldTarget(null)}
                aria-label="Close dialog"
                className="rounded-lg p-1 text-white/90 hover:bg-white/10"
              >
                <X size={18} />
              </button>
            </div>
            <div className="space-y-3 p-4">
              <p className="text-xs text-slate-700">
                Dispatch File: <span className="font-bold text-slate-900">{fieldTarget.file_name}</span>
              </p>
              <div>
                <label className="mb-1 block text-xs font-bold text-slate-700">
                  Upload Field Check Photos / Videos <span className="text-rose-600">*</span>
                </label>
                <input
                  type="file"
                  accept="image/*,video/*,.jpg,.jpeg,.png,.gif,.webp,.mp4,.mov,.webm,.avi,.mkv,.m4v,.3gp"
                  multiple
                  required
                  onChange={(e) => setFieldPhotoFiles(e.target.files ? Array.from(e.target.files) : [])}
                  className="block w-full rounded-xl border border-slate-200 bg-slate-50 p-2 text-xs text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white"
                />
                <p className="mt-1 text-[10px] text-slate-500">
                  Photos (JPG, PNG, WEBP) or Videos (MP4, MOV, WEBM, AVI, MKV) supported.
                </p>
                {fieldPhotoFiles.length > 0 && (
                  <div className="mt-1.5 flex flex-wrap items-center gap-1.5">
                    <span className="text-[11px] font-semibold text-indigo-700">
                      {fieldPhotoFiles.length} file(s) selected:
                    </span>
                    {fieldPhotoFiles.map((f, idx) => {
                      const isVid =
                        (f.type && f.type.startsWith('video/')) ||
                        /\.(mp4|mov|webm|avi|mkv|m4v|3gp)$/i.test(f.name);
                      return (
                        <span
                          key={`${f.name}-${idx}`}
                          className={`inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-[10px] font-semibold ${
                            isVid ? 'bg-purple-100 text-purple-800' : 'bg-indigo-100 text-indigo-800'
                          }`}
                        >
                          {isVid ? <Video size={11} /> : <ImageIcon size={11} />}
                          <span className="max-w-[120px] truncate">{f.name}</span>
                        </span>
                      );
                    })}
                  </div>
                )}
              </div>
              <div>
                <label className="mb-1 block text-xs font-bold text-slate-700">Field Dispatch Remarks</label>
                <textarea
                  rows={3}
                  autoFocus
                  value={fieldRemark}
                  onChange={(e) => setFieldRemark(e.target.value)}
                  placeholder="Enter field verification remarks..."
                  className="w-full rounded-xl border border-slate-200 p-2.5 text-xs focus:border-indigo-500 focus:outline-none"
                />
              </div>
              <div className="flex justify-end gap-2 pt-2">
                <button
                  type="button"
                  disabled={submitting}
                  onClick={() => setFieldTarget(null)}
                  className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  disabled={submitting || fieldPhotoFiles.length === 0}
                  className="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-700 disabled:opacity-50"
                >
                  <Upload size={14} />
                  <span>{submitting ? 'Submitting...' : 'Submit Field Dispatch'}</span>
                </button>
              </div>
            </div>
          </form>
        )}
      </NativeModalDialog>

      {/* MODAL: Step 4A Mark Received */}
      <NativeModalDialog
        open={Boolean(receiveTarget)}
        onClose={() => !submitting && setReceiveTarget(null)}
        titleId={receiveTitleId}
      >
        {receiveTarget && (
          <form onSubmit={handleConfirmReceived}>
            <div className="flex items-center justify-between bg-emerald-600 px-4 py-3 text-white">
              <h1 id={receiveTitleId} className="text-sm font-bold">
                Mark Received (All OK)
              </h1>
              <button
                type="button"
                disabled={submitting}
                onClick={() => setReceiveTarget(null)}
                aria-label="Close dialog"
                className="rounded-lg p-1 text-white/90 hover:bg-white/10"
              >
                <X size={18} />
              </button>
            </div>
            <div className="space-y-3 p-4">
              <p className="text-xs text-slate-600">
                Confirm full material received on site for <span className="font-bold text-slate-900">{receiveTarget.file_name}</span>?
              </p>
              <div>
                <label className="mb-1 block text-xs font-bold text-slate-700">Receiving Remark (Optional)</label>
                <textarea
                  rows={3}
                  autoFocus
                  value={receiveRemark}
                  onChange={(e) => setReceiveRemark(e.target.value)}
                  placeholder="Enter any site receiving note..."
                  className="w-full rounded-xl border border-slate-200 p-2.5 text-xs focus:border-emerald-500 focus:outline-none"
                />
              </div>
              <div className="flex justify-end gap-2 pt-2">
                <button
                  type="button"
                  disabled={submitting}
                  onClick={() => setReceiveTarget(null)}
                  className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  disabled={submitting}
                  className="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700 disabled:opacity-50"
                >
                  <CheckCircle2 size={14} />
                  <span>{submitting ? 'Saving...' : 'Confirm Received'}</span>
                </button>
              </div>
            </div>
          </form>
        )}
      </NativeModalDialog>

      {/* MODAL: Step 4B Short Material Request (Dynamic Multi-Row Item + Qty) */}
      <NativeModalDialog
        open={Boolean(shortMatTarget)}
        onClose={() => !submitting && setShortMatTarget(null)}
        titleId={shortMatTitleId}
        maxWidthClass="max-w-xl"
      >
        {shortMatTarget && (
          <form onSubmit={handleSubmitShortMaterial} className="flex flex-col max-h-[88vh]">
            <div className="flex items-center justify-between bg-rose-600 px-4 py-3 text-white shrink-0">
              <h1 id={shortMatTitleId} className="text-sm font-bold flex items-center gap-1.5">
                <AlertTriangle size={15} />
                Short Material Request
              </h1>
              <button
                type="button"
                disabled={submitting}
                onClick={() => setShortMatTarget(null)}
                aria-label="Close dialog"
                className="rounded-lg p-1 text-white/90 hover:bg-white/10"
              >
                <X size={18} />
              </button>
            </div>
            <div className="space-y-3 p-4 overflow-y-auto">
              <p className="text-xs text-slate-700">
                BOM 3 Dispatch File: <span className="font-bold text-slate-900">{shortMatTarget.file_name}</span>
              </p>

              <div>
                <label className="mb-1 block text-xs font-bold text-slate-700">General Note / Remarks (Optional)</label>
                <input
                  type="text"
                  autoFocus
                  value={shortMatGeneralNote}
                  onChange={(e) => setShortMatGeneralNote(e.target.value)}
                  placeholder="Any overall receiving note..."
                  className="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-rose-500 focus:outline-none"
                />
              </div>

              <div className="space-y-2">
                <div className="flex items-center justify-between">
                  <span className="text-xs font-bold text-slate-800">Short Material Item List</span>
                  <button
                    type="button"
                    onClick={handleAddShortRow}
                    className="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-emerald-700"
                  >
                    <Plus size={12} />
                    Add Row
                  </button>
                </div>

                {shortMatRows.map((row, idx) => (
                  <div key={idx} className="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 p-2">
                    <input
                      type="text"
                      required
                      value={row.item_name}
                      onChange={(e) => handleUpdateShortRow(idx, 'item_name', e.target.value)}
                      placeholder="Short Material Item"
                      className="min-w-0 flex-[2] rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs focus:border-rose-500 focus:outline-none"
                    />
                    <input
                      type="text"
                      required
                      value={row.qty}
                      onChange={(e) => handleUpdateShortRow(idx, 'qty', e.target.value)}
                      placeholder="Qty"
                      className="min-w-0 flex-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs focus:border-rose-500 focus:outline-none"
                    />
                    <button
                      type="button"
                      disabled={shortMatRows.length === 1}
                      onClick={() => handleRemoveShortRow(idx)}
                      aria-label="Remove row"
                      className="rounded-lg p-1.5 text-rose-600 hover:bg-rose-100 disabled:opacity-30"
                    >
                      <Trash2 size={14} />
                    </button>
                  </div>
                ))}
              </div>

              <div className="flex justify-end gap-2 pt-2">
                <button
                  type="button"
                  disabled={submitting}
                  onClick={() => setShortMatTarget(null)}
                  className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  disabled={submitting}
                  className="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700 disabled:opacity-50"
                >
                  <AlertTriangle size={14} />
                  <span>{submitting ? 'Submitting...' : 'Submit Short Material Request'}</span>
                </button>
              </div>
            </div>
          </form>
        )}
      </NativeModalDialog>

      {/* MODAL: Step 6 Raise BOM 3 Item Query (Batch + Unsaved Close Guard) */}
      <NativeModalDialog
        open={Boolean(queryTarget)}
        onClose={requestCloseRaiseQueryModal}
        titleId={queryTitleId}
      >
        {queryTarget && (
          <form onSubmit={handleSubmitBom3Query} noValidate className="flex flex-col max-h-[88vh]">
            <div className="flex items-center justify-between bg-rose-600 px-4 py-3 text-white shrink-0">
              <h1 id={queryTitleId} className="text-sm font-bold flex items-center gap-1.5">
                <MessageSquare size={15} />
                Add BOM 3 Item Queries
              </h1>
              <button
                type="button"
                disabled={submitting}
                onClick={requestCloseRaiseQueryModal}
                aria-label="Close dialog"
                className="rounded-lg p-1 text-white/90 hover:bg-white/10"
              >
                <X size={18} />
              </button>
            </div>

            {qShowCloseConfirm && (
              <div
                role="alertdialog"
                aria-labelledby="bom3-close-confirm-title"
                className="border-b-2 border-orange-400 bg-orange-50 px-4 py-3 text-xs shrink-0 space-y-2"
              >
                <div className="flex items-start gap-2 text-orange-900">
                  <AlertTriangle size={16} className="shrink-0 mt-0.5 text-orange-600" />
                  <div>
                    <div id="bom3-close-confirm-title" className="font-bold">
                      Are you sure you want to discard and close?
                    </div>
                    <p className="mt-0.5 text-[11px] text-orange-800">
                      You have{' '}
                      {[
                        savedQueries.length > 0
                          ? `${savedQueries.length} saved quer${savedQueries.length === 1 ? 'y' : 'ies'} not submitted yet`
                          : '',
                        hasUnsavedQueryDraft() ? 'an unsaved query draft in the editor' : '',
                      ]
                        .filter(Boolean)
                        .join(' and ')}
                      . Closing now will lose all unsaved and unsubmitted data.
                    </p>
                  </div>
                </div>
                <div className="flex justify-end gap-2">
                  <button
                    ref={qKeepEditingBtnRef}
                    type="button"
                    onClick={() => setQShowCloseConfirm(false)}
                    className="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-[11px] font-bold text-slate-700 hover:bg-slate-50"
                  >
                    Keep Editing
                  </button>
                  <button
                    type="button"
                    onClick={forceCloseRaiseQueryModal}
                    className="rounded-lg bg-rose-600 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-rose-700"
                  >
                    Yes, Discard &amp; Close
                  </button>
                </div>
              </div>
            )}

            <div className="space-y-3 p-4 overflow-y-auto text-xs flex-1">
              <div className="rounded-xl border border-slate-200 bg-slate-50 p-2.5 flex items-center justify-between gap-2">
                <div className="min-w-0 space-y-0.5">
                  <div className="text-[10px] font-bold uppercase text-slate-400">BOM 3 Dispatch File</div>
                  <div className="font-bold text-slate-900 truncate">{queryTarget.file_name}</div>
                  <div className="text-[11px] text-slate-500">
                    Client: <span className="font-semibold text-slate-700">{queryTarget.client_name}</span> ({queryTarget.client_sr_id || `HC${queryTarget.client_id}`})
                  </div>
                </div>
                <button
                  type="button"
                  onClick={handleAddNewQueryClick}
                  className="shrink-0 inline-flex items-center gap-1 rounded-lg bg-indigo-600 px-2.5 py-1.5 text-[11px] font-bold text-white hover:bg-indigo-700"
                >
                  <Plus size={13} />
                  <span>Add New Query</span>
                </button>
              </div>

              <div className="space-y-1.5">
                <div className="flex items-center justify-between">
                  <span className="text-[11px] font-bold uppercase tracking-wide text-slate-700">
                    Saved Queries Ready to Submit ({savedQueries.length})
                  </span>
                </div>
                {savedQueries.length === 0 ? (
                  <div className="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-3 py-2.5 text-center text-[11px] text-slate-500">
                    No queries saved yet. Fill the query form below and click <strong>Save Query</strong>.
                  </div>
                ) : (
                  <div className="space-y-2">
                    {savedQueries.map((item, idx) => (
                      <div
                        key={`saved-q-${idx}`}
                        className={`rounded-xl border p-2.5 space-y-1 ${
                          editingQueryIndex === idx ? 'border-indigo-400 bg-indigo-50/50' : 'border-slate-200 bg-white'
                        }`}
                      >
                        <div className="flex items-start justify-between gap-2">
                          <div className="font-bold text-slate-900">
                            #{idx + 1} — {item.queryType}
                          </div>
                          <div className="flex items-center gap-1 shrink-0">
                            <button
                              type="button"
                              onClick={() => handleEditSavedQuery(idx)}
                              aria-label={`Edit query ${idx + 1}`}
                              className="rounded-md border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] font-bold text-slate-700 hover:bg-slate-100 inline-flex items-center gap-1"
                            >
                              <Pencil size={11} />
                              <span>Edit</span>
                            </button>
                            <button
                              type="button"
                              onClick={() => handleRemoveSavedQuery(idx)}
                              aria-label={`Remove query ${idx + 1}`}
                              className="rounded-md border border-rose-200 bg-rose-50 px-2 py-1 text-[10px] font-bold text-rose-700 hover:bg-rose-100 inline-flex items-center"
                            >
                              <Trash2 size={11} />
                            </button>
                          </div>
                        </div>
                        {item.queryType === 'Size Issue — Cut list Error' && (
                          <div className="flex flex-wrap gap-1.5 text-[10px]">
                            <span className="rounded bg-amber-100 px-1.5 py-0.5 font-semibold text-amber-800">Box: {item.boxNo}</span>
                            <span className="rounded bg-slate-100 px-1.5 py-0.5 font-semibold text-slate-700">Rec: {item.receivedSize}</span>
                            <span className="rounded bg-sky-100 px-1.5 py-0.5 font-semibold text-sky-800">Req: {item.requiredSize}</span>
                          </div>
                        )}
                        {item.queryType === 'Validation Error / Additional Requirement' && (
                          <div className="flex flex-wrap gap-1.5 text-[10px]">
                            <span className="rounded bg-amber-100 px-1.5 py-0.5 font-semibold text-amber-800">Box/Area: {item.boxNoOrArea}</span>
                            <span className="rounded bg-slate-100 px-1.5 py-0.5 font-semibold text-slate-700">Reason: {item.reasonOfRequirement}</span>
                            <span className="rounded bg-sky-100 px-1.5 py-0.5 font-semibold text-sky-800">Req: {item.requiredSize}</span>
                          </div>
                        )}
                        <div className="text-[11px] text-slate-600 break-words">
                          <span className="font-semibold text-slate-700">Remark:</span> {item.remarks}
                        </div>
                        {item.uploadedFile.file_url ? (
                          <button
                            type="button"
                            onClick={() =>
                              openFilePreview({
                                url: item.uploadedFile.file_url,
                                title: item.uploadedFile.orig_name,
                                isImage: item.uploadedFile.is_image,
                                isVideo: item.uploadedFile.is_video,
                              })
                            }
                            className="inline-flex items-center gap-1 rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700"
                          >
                            <CheckCircle2 size={11} />
                            <span>{item.uploadedFile.orig_name || item.uploadedFile.file_name}</span>
                          </button>
                        ) : null}
                      </div>
                    ))}
                  </div>
                )}
              </div>

              {qBatchWarning && (
                <div role="alert" className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[11px] font-semibold text-red-700 flex items-start gap-1.5">
                  <AlertCircle size={14} className="shrink-0 mt-0.5 text-red-600" />
                  <span>{qBatchWarning}</span>
                </div>
              )}

              {qEditorOpen && (
                <div className="rounded-xl border border-slate-300 bg-white p-3 space-y-3">
                  <div className="flex items-center justify-between border-b border-slate-100 pb-2">
                    <span className="font-bold text-slate-800">
                      {editingQueryIndex !== null
                        ? `Edit Saved Query #${editingQueryIndex + 1}`
                        : `Query Entry #${savedQueries.length + 1}`}
                    </span>
                    {editingQueryIndex !== null && (
                      <span className="rounded bg-indigo-100 px-2 py-0.5 text-[10px] font-bold text-indigo-700">
                        Editing
                      </span>
                    )}
                  </div>

                  {qFormError && (
                    <div role="alert" className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[11px] font-medium text-red-700 flex items-start gap-1.5">
                      <AlertCircle size={14} className="shrink-0 mt-0.5 text-red-600" />
                      <span>{qFormError}</span>
                    </div>
                  )}

                  <div>
                    <label htmlFor="bom3-q-type" className="block font-bold text-slate-700 mb-1">
                      Query Type <span className="text-rose-600">*</span>
                    </label>
                    <select
                      ref={qTypeSelectRef}
                      id="bom3-q-type"
                      value={qType}
                      onChange={(e) => {
                        setQType(e.target.value);
                        setQBoxNo('');
                        setQBoxNoArea('');
                        setQReceivedSize('');
                        setQRequiredSize('');
                        setQReason('');
                        setQFormError('');
                      }}
                      className="w-full min-h-[42px] rounded-xl border border-slate-300 bg-white px-2.5 py-2 text-xs font-medium text-slate-800 focus:border-rose-500 focus:outline-none"
                    >
                      <option value="">-- Select Query Type --</option>
                      {BOM3_QUERY_TYPES.map((opt) => (
                        <option key={opt} value={opt}>{opt}</option>
                      ))}
                    </select>
                  </div>

                  {qType === 'Size Issue — Cut list Error' && (
                    <div className="rounded-xl border border-amber-200 bg-amber-50/70 p-3 space-y-2.5">
                      <div>
                        <label htmlFor="bom3-q-boxno" className="block font-bold text-slate-700 mb-1">
                          Box No <span className="text-rose-600">*</span>
                        </label>
                        <input
                          id="bom3-q-boxno"
                          type="text"
                          value={qBoxNo}
                          onChange={(e) => { setQBoxNo(e.target.value); setQFormError(''); }}
                          placeholder="Enter Box No"
                          className="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs focus:border-rose-500 focus:outline-none"
                        />
                      </div>
                      <div className="grid grid-cols-2 gap-2">
                        <div>
                          <label htmlFor="bom3-q-rec-size" className="block font-bold text-slate-700 mb-1">
                            Received Size <span className="text-rose-600">*</span>
                          </label>
                          <input
                            id="bom3-q-rec-size"
                            type="text"
                            value={qReceivedSize}
                            onChange={(e) => { setQReceivedSize(e.target.value); setQFormError(''); }}
                            placeholder="e.g. 600x450 mm"
                            className="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs focus:border-rose-500 focus:outline-none"
                          />
                        </div>
                        <div>
                          <label htmlFor="bom3-q-req-size-1" className="block font-bold text-slate-700 mb-1">
                            Required Size <span className="text-rose-600">*</span>
                          </label>
                          <input
                            id="bom3-q-req-size-1"
                            type="text"
                            value={qRequiredSize}
                            onChange={(e) => { setQRequiredSize(e.target.value); setQFormError(''); }}
                            placeholder="e.g. 650x450 mm"
                            className="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs focus:border-rose-500 focus:outline-none"
                          />
                        </div>
                      </div>
                    </div>
                  )}

                  {qType === 'Validation Error / Additional Requirement' && (
                    <div className="rounded-xl border border-sky-200 bg-sky-50/70 p-3 space-y-2.5">
                      <div>
                        <label htmlFor="bom3-q-box-area" className="block font-bold text-slate-700 mb-1">
                          Box No or Area <span className="text-rose-600">*</span>
                        </label>
                        <input
                          id="bom3-q-box-area"
                          type="text"
                          value={qBoxNoArea}
                          onChange={(e) => { setQBoxNoArea(e.target.value); setQFormError(''); }}
                          placeholder="Enter Box No or Area"
                          className="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs focus:border-rose-500 focus:outline-none"
                        />
                      </div>
                      <div>
                        <label htmlFor="bom3-q-reason" className="block font-bold text-slate-700 mb-1">
                          Reason of Requirement <span className="text-rose-600">*</span>
                        </label>
                        <input
                          id="bom3-q-reason"
                          type="text"
                          value={qReason}
                          onChange={(e) => { setQReason(e.target.value); setQFormError(''); }}
                          placeholder="Enter reason of requirement"
                          className="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs focus:border-rose-500 focus:outline-none"
                        />
                      </div>
                      <div>
                        <label htmlFor="bom3-q-req-size-2" className="block font-bold text-slate-700 mb-1">
                          Required Size <span className="text-rose-600">*</span>
                        </label>
                        <input
                          id="bom3-q-req-size-2"
                          type="text"
                          value={qRequiredSize}
                          onChange={(e) => { setQRequiredSize(e.target.value); setQFormError(''); }}
                          placeholder="Enter required size"
                          className="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs focus:border-rose-500 focus:outline-none"
                        />
                      </div>
                    </div>
                  )}

                  <div>
                    <label htmlFor="bom3-q-remarks" className="block font-bold text-slate-700 mb-1">
                      Remarks <span className="text-rose-600">*</span>
                    </label>
                    <textarea
                      id="bom3-q-remarks"
                      rows={2}
                      value={qRemarks}
                      onChange={(e) => { setQRemarks(e.target.value); setQFormError(''); }}
                      placeholder="Enter BOM 3 query remarks..."
                      className="w-full rounded-xl border border-slate-300 bg-white p-2.5 text-xs focus:border-rose-500 focus:outline-none"
                    />
                  </div>

                  <div>
                    <label htmlFor="bom3-q-file" className="block font-bold text-slate-700 mb-1">
                      Upload File (Image / Video / PDF) <span className="text-rose-600">*</span>
                    </label>
                    <input
                      id="bom3-q-file"
                      type="file"
                      accept="image/*,video/*,.pdf,.jpg,.jpeg,.png,.gif,.webp,.mp4,.mov,.webm,.avi,.mkv,.m4v,.3gp"
                      onChange={(e) => handleBom3QueryFileSelect(e.target.files)}
                      className="block w-full rounded-xl border border-slate-200 bg-slate-50 p-2 text-xs text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-rose-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white"
                    />
                    {qUploadState !== 'idle' && (
                      <div className="mt-2 rounded-xl border border-slate-200 bg-slate-50 p-2.5 space-y-1.5">
                        <div className="flex items-center justify-between text-[11px] font-bold">
                          <span className={qUploadState === 'error' ? 'text-rose-600' : qUploadState === 'done' ? 'text-emerald-700' : 'text-sky-700'}>
                            {qUploadState === 'error' ? qUploadError : qUploadMeta}
                          </span>
                          {qUploadState === 'uploading' && <span>{qUploadProgress}%</span>}
                        </div>
                        {qUploadState === 'uploading' && (
                          <div className="h-2 w-full overflow-hidden rounded-full bg-slate-200">
                            <div className="h-full bg-sky-600 transition-all duration-150" style={{ width: `${qUploadProgress}%` }} />
                          </div>
                        )}
                        {qUploadedFile?.file_url && qUploadState === 'done' && (
                          <button
                            type="button"
                            onClick={() =>
                              openFilePreview({
                                url: qUploadedFile.file_url,
                                title: qUploadedFile.orig_name,
                                isImage: qUploadedFile.is_image,
                                isVideo: qUploadedFile.is_video,
                              })
                            }
                            className="inline-flex items-center gap-1 rounded-md border border-emerald-200 bg-white px-2 py-1 text-[10px] font-bold text-emerald-700"
                          >
                            <CheckCircle2 size={11} />
                            <span>Preview Uploaded File</span>
                          </button>
                        )}
                      </div>
                    )}
                  </div>

                  <div className="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button
                      type="button"
                      onClick={handleDiscardQueryDraft}
                      className="rounded-lg border border-slate-200 px-3 py-1.5 text-[11px] font-semibold text-slate-600 hover:bg-slate-50"
                    >
                      Discard Draft
                    </button>
                    <button
                      type="button"
                      disabled={qUploadState !== 'done' || !qUploadedFile?.file_name || !qType}
                      onClick={handleSaveQueryItem}
                      className="inline-flex items-center gap-1 rounded-lg bg-indigo-600 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-45"
                    >
                      <Save size={12} />
                      <span>{editingQueryIndex !== null ? 'Update Saved Query' : 'Save Query'}</span>
                    </button>
                  </div>
                </div>
              )}
            </div>

            <div className="flex items-center justify-end gap-2 px-4 py-3 border-t border-slate-200 bg-slate-50 shrink-0">
              <button
                type="button"
                disabled={submitting}
                onClick={requestCloseRaiseQueryModal}
                className="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
              >
                Cancel
              </button>
              <button
                type="submit"
                disabled={submitting || savedQueries.length === 0 || qUploadState === 'uploading'}
                className="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-45"
              >
                <CheckCircle2 size={14} />
                <span>{submitting ? 'Submitting...' : `Submit All Queries (${savedQueries.length})`}</span>
              </button>
            </div>
          </form>
        )}
      </NativeModalDialog>

      {/* MODAL: Step 7 Resolve / Initiate Re-Dispatch BOM 3 Item Query */}
      <NativeModalDialog
        open={Boolean(resolveQTarget)}
        onClose={() => !resolveQUploading && !submitting && closeResolveQueryModal()}
        titleId={resolveQTitleId}
      >
        {resolveQTarget && (() => {
          const rqCode = resolveQTarget.query_code || `BOM3-QRY-${String(resolveQTarget.id).padStart(5, '0')}`;
          const rd = resolveQTarget.linked_redispatch;
          const hasActiveRd = Boolean(rd && rd.status !== 'Rejected' && rd.status !== 'Reject' && rd.status !== 'Received');
          return (
            <form onSubmit={handleSubmitResolveQuery} className="flex flex-col max-h-[88vh]">
              <div className={`flex items-center justify-between px-4 py-3 text-white shrink-0 ${resolveQAction === 'redispatch' ? 'bg-purple-700' : 'bg-emerald-600'}`}>
                <h1 id={resolveQTitleId} className="text-sm font-bold flex items-center gap-1.5">
                  <CheckCircle2 size={15} />
                  Resolve / Re-Dispatch ({rqCode})
                </h1>
                <button
                  type="button"
                  disabled={resolveQUploading || submitting}
                  onClick={closeResolveQueryModal}
                  aria-label="Close dialog"
                  className="rounded-lg p-1 text-white/90 hover:bg-white/10"
                >
                  <X size={18} />
                </button>
              </div>
              <div className="space-y-3 p-4 overflow-y-auto text-xs">
                <div className="rounded-xl border border-slate-200 bg-slate-50 p-2.5 space-y-1">
                  <div className="flex flex-wrap items-center gap-1.5">
                    <span className="rounded bg-slate-900 px-1.5 py-0.5 font-mono text-[10px] font-bold text-white">{rqCode}</span>
                    <span className="font-bold text-slate-900">
                      {resolveQTarget.dispatch_file_name || `BOM 3 #${resolveQTarget.bom3_dispatch_id}`}
                    </span>
                  </div>
                  {resolveQTarget.query_type && (
                    <span className="inline-block rounded-full bg-rose-100 border border-rose-200 px-2 py-0.5 text-[10px] font-bold text-rose-800">
                      {resolveQTarget.query_type}
                    </span>
                  )}
                  <div className="text-[11px] text-slate-700">
                    <strong>Raised Query:</strong> {resolveQTarget.remarks}
                  </div>
                </div>

                {resolveQError && (
                  <div role="alert" className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[11px] font-medium text-red-700">
                    {resolveQError}
                  </div>
                )}

                <div className="space-y-2">
                  <span className="block font-bold text-slate-700">Resolution Decision <span className="text-rose-600">*</span></span>
                  <label className="flex items-start gap-2 rounded-xl border border-emerald-300 bg-emerald-50/70 p-2.5 cursor-pointer">
                    <input
                      type="radio"
                      name="bom3_res_action"
                      checked={resolveQAction === 'resolve'}
                      onChange={() => setResolveQAction('resolve')}
                      className="mt-0.5"
                    />
                    <div>
                      <div className="font-bold text-emerald-900">Final Resolve (Close Query)</div>
                      <div className="text-[11px] text-emerald-800">Permanently close {rqCode} with closing comment.</div>
                    </div>
                  </label>
                  <label className={`flex items-start gap-2 rounded-xl border border-purple-300 bg-purple-50/70 p-2.5 ${hasActiveRd ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer'}`}>
                    <input
                      type="radio"
                      name="bom3_res_action"
                      checked={resolveQAction === 'redispatch'}
                      disabled={hasActiveRd}
                      onChange={() => setResolveQAction('redispatch')}
                      className="mt-0.5"
                    />
                    <div>
                      <div className="font-bold text-purple-900">Not Resolved — Initiate Re-Dispatch</div>
                      <div className="text-[11px] text-purple-800">Replacement dispatch goes Step 1 → Step 2 → Step 3 → Step 4.</div>
                    </div>
                  </label>
                  {hasActiveRd && (
                    <div className="rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1.5 text-[11px] text-sky-900">
                      Active Re-Dispatch ({rd?.status || 'Pending'}) is already in progress. Complete it first.
                    </div>
                  )}
                </div>

                <div>
                  <label htmlFor="bom3-res-remarks" className="block font-bold text-slate-700 mb-1">
                    Comment / Remarks <span className="text-rose-600">*</span>
                  </label>
                  <textarea
                    id="bom3-res-remarks"
                    rows={3}
                    required
                    value={resolveQRemarks}
                    onChange={(e) => { setResolveQRemarks(e.target.value); setResolveQError(''); }}
                    placeholder="Enter comment or resolution remarks..."
                    className="w-full rounded-xl border border-slate-300 bg-white p-2.5 text-xs focus:border-emerald-500 focus:outline-none"
                  />
                </div>

                <div>
                  <label htmlFor="bom3-res-media" className="block font-bold text-slate-700 mb-1">
                    Upload Proof Media (Optional — Photo / Video / PDF)
                  </label>
                  <input
                    id="bom3-res-media"
                    type="file"
                    multiple
                    accept="image/*,video/*,.pdf,.jpg,.jpeg,.png,.gif,.webp,.mp4,.mov,.webm,.avi,.mkv,.m4v,.3gp"
                    disabled={resolveQUploading || submitting}
                    onChange={(e) => handleBom3ResolveFiles(e.target.files)}
                    className="block w-full rounded-xl border border-slate-200 bg-slate-50 p-2 text-xs text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white"
                  />
                  {(resolveQUploading || resolveQProgress > 0 || resolveQUploadErr) && (
                    <div className="mt-2 rounded-xl border border-slate-200 bg-slate-50 p-2.5 space-y-1.5">
                      <div className="flex items-center justify-between text-[11px] font-bold">
                        <span className={resolveQUploadErr ? 'text-rose-600' : 'text-emerald-700'}>
                          {resolveQUploadErr || resolveQMeta}
                        </span>
                        {resolveQUploading && <span>{resolveQProgress}%</span>}
                      </div>
                      {resolveQUploading && (
                        <div className="h-2 w-full overflow-hidden rounded-full bg-slate-200">
                          <div className="h-full bg-emerald-600 transition-all duration-150" style={{ width: `${resolveQProgress}%` }} />
                        </div>
                      )}
                    </div>
                  )}
                </div>

                <div className="flex justify-end gap-2 pt-2 border-t border-slate-100">
                  <button
                    type="button"
                    disabled={resolveQUploading || submitting}
                    onClick={closeResolveQueryModal}
                    className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                  >
                    Cancel
                  </button>
                  <button
                    type="submit"
                    disabled={resolveQUploading || submitting || !resolveQRemarks.trim()}
                    className={`inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold text-white disabled:cursor-not-allowed disabled:opacity-45 ${
                      resolveQAction === 'redispatch' ? 'bg-purple-600 hover:bg-purple-700' : 'bg-emerald-600 hover:bg-emerald-700'
                    }`}
                  >
                    <CheckCircle2 size={14} />
                    <span>
                      {submitting
                        ? 'Saving...'
                        : resolveQAction === 'redispatch'
                        ? 'Initiate Re-Dispatch'
                        : 'Mark Final Resolved'}
                    </span>
                  </button>
                </div>
              </div>
            </form>
          );
        })()}
      </NativeModalDialog>

      {/* MODAL: Add BOM 3 Query Comment */}
      <NativeModalDialog
        open={Boolean(cmtQTarget)}
        onClose={() => !cmtUploading && !submitting && closeCommentQueryModal()}
        titleId={cmtQTitleId}
      >
        {cmtQTarget && (
          <form onSubmit={handleSubmitCommentQuery} className="flex flex-col max-h-[88vh]">
            <div className="flex items-center justify-between bg-slate-900 px-4 py-3 text-white shrink-0">
              <h1 id={cmtQTitleId} className="text-sm font-bold flex items-center gap-1.5">
                <MessageSquare size={15} />
                Add Comment ({cmtQTarget.query_code || `BOM3-QRY-${String(cmtQTarget.id).padStart(5, '0')}`})
              </h1>
              <button
                type="button"
                disabled={cmtUploading || submitting}
                onClick={closeCommentQueryModal}
                aria-label="Close dialog"
                className="rounded-lg p-1 text-white/90 hover:bg-white/10"
              >
                <X size={18} />
              </button>
            </div>
            <div className="space-y-3 p-4 overflow-y-auto text-xs">
              {cmtError && (
                <div role="alert" className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[11px] font-medium text-red-700">
                  {cmtError}
                </div>
              )}
              <div>
                <label htmlFor="bom3-cmt-text" className="block font-bold text-slate-700 mb-1">
                  Comment / Update <span className="text-rose-600">*</span>
                </label>
                <textarea
                  id="bom3-cmt-text"
                  rows={3}
                  required
                  value={cmtText}
                  onChange={(e) => { setCmtText(e.target.value); setCmtError(''); }}
                  placeholder="Enter comment on this BOM 3 query..."
                  className="w-full rounded-xl border border-slate-300 bg-white p-2.5 text-xs focus:border-slate-500 focus:outline-none"
                />
              </div>
              <div>
                <label htmlFor="bom3-cmt-media" className="block font-bold text-slate-700 mb-1">
                  Attach Proof (Optional — Photo / Video / PDF)
                </label>
                <input
                  id="bom3-cmt-media"
                  type="file"
                  multiple
                  accept="image/*,video/*,.pdf,.jpg,.jpeg,.png,.gif,.webp,.mp4,.mov,.webm,.avi,.mkv,.m4v,.3gp"
                  disabled={cmtUploading || submitting}
                  onChange={(e) => handleBom3CmtFiles(e.target.files)}
                  className="block w-full rounded-xl border border-slate-200 bg-slate-50 p-2 text-xs text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-800 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white"
                />
                {(cmtUploading || cmtProgress > 0 || cmtUploadErr) && (
                  <div className="mt-2 rounded-xl border border-slate-200 bg-slate-50 p-2.5 space-y-1">
                    <div className="flex items-center justify-between text-[11px] font-bold">
                      <span className={cmtUploadErr ? 'text-rose-600' : 'text-emerald-700'}>{cmtUploadErr || cmtMeta}</span>
                      {cmtUploading && <span>{cmtProgress}%</span>}
                    </div>
                  </div>
                )}
              </div>
              <div className="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button
                  type="button"
                  disabled={cmtUploading || submitting}
                  onClick={closeCommentQueryModal}
                  className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  disabled={cmtUploading || submitting || !cmtText.trim()}
                  className="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white hover:bg-slate-800 disabled:opacity-45"
                >
                  <Save size={13} />
                  <span>{submitting ? 'Saving...' : 'Save Comment'}</span>
                </button>
              </div>
            </div>
          </form>
        )}
      </NativeModalDialog>

      {/* MODAL: Upload BOM 3 Re-Dispatch (Step 1 Mobile) */}
      <NativeModalDialog
        open={Boolean(rdTarget)}
        onClose={() => !rdUploading && !submitting && closeRedispatchModal()}
        titleId={rdTitleId}
      >
        {rdTarget && (
          <form onSubmit={handleSubmitRedispatch} className="flex flex-col max-h-[88vh]">
            <div className="flex items-center justify-between bg-purple-700 px-4 py-3 text-white shrink-0">
              <h1 id={rdTitleId} className="text-sm font-bold flex items-center gap-1.5">
                <RotateCcw size={15} />
                Upload BOM 3 Re-Dispatch ({rdTarget.query_code || `BOM3-QRY-${String(rdTarget.id).padStart(5, '0')}`})
              </h1>
              <button
                type="button"
                disabled={rdUploading || submitting}
                onClick={closeRedispatchModal}
                aria-label="Close dialog"
                className="rounded-lg p-1 text-white/90 hover:bg-white/10"
              >
                <X size={18} />
              </button>
            </div>
            <div className="space-y-3 p-4 overflow-y-auto text-xs">
              {rdError && (
                <div role="alert" className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[11px] font-medium text-red-700">
                  {rdError}
                </div>
              )}
              <div className="rounded-xl border border-purple-200 bg-purple-50/60 p-2.5 text-[11px] text-purple-900">
                Uploading replacement BOM 3 dispatch against <strong>{rdTarget.query_code || `BOM3-QRY-${String(rdTarget.id).padStart(5, '0')}`}</strong> ({rdTarget.dispatch_file_name || 'BOM 3 File'}).
              </div>
              <div>
                <label htmlFor="bom3-rd-packets" className="block font-bold text-slate-700 mb-1">
                  No of Packets / Bundle <span className="text-rose-600">*</span>
                </label>
                <input
                  id="bom3-rd-packets"
                  type="text"
                  required
                  value={rdNoOfBox}
                  onChange={(e) => setRdNoOfBox(e.target.value)}
                  placeholder="Enter No of Packets (e.g. 2)"
                  className="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs focus:border-purple-500 focus:outline-none"
                />
              </div>
              <div>
                <label htmlFor="bom3-rd-media" className="block font-bold text-slate-700 mb-1">
                  Upload Dispatch File / Material Photos or Videos <span className="text-rose-600">*</span>
                </label>
                <input
                  id="bom3-rd-media"
                  type="file"
                  multiple
                  accept="image/*,video/*,.pdf,.jpg,.jpeg,.png,.gif,.webp,.mp4,.mov,.webm,.avi,.mkv,.m4v,.3gp"
                  disabled={rdUploading || submitting}
                  onChange={(e) => handleBom3RdFiles(e.target.files)}
                  className="block w-full rounded-xl border border-slate-200 bg-slate-50 p-2 text-xs text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-purple-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white"
                />
                {(rdUploading || rdProgress > 0 || rdUploadErr) && (
                  <div className="mt-2 rounded-xl border border-slate-200 bg-slate-50 p-2.5 space-y-1">
                    <div className="flex items-center justify-between text-[11px] font-bold">
                      <span className={rdUploadErr ? 'text-rose-600' : 'text-purple-800'}>{rdUploadErr || rdMeta}</span>
                      {rdUploading && <span>{rdProgress}%</span>}
                    </div>
                  </div>
                )}
              </div>
              <div className="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button
                  type="button"
                  disabled={rdUploading || submitting}
                  onClick={closeRedispatchModal}
                  className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  disabled={rdUploading || submitting || rdMedia.length === 0 || !rdNoOfBox.trim()}
                  className="inline-flex items-center gap-1.5 rounded-xl bg-purple-600 px-4 py-2 text-xs font-bold text-white hover:bg-purple-700 disabled:opacity-45"
                >
                  <Upload size={13} />
                  <span>{submitting ? 'Submitting...' : 'Submit Re-Dispatch'}</span>
                </button>
              </div>
            </div>
          </form>
        )}
      </NativeModalDialog>
    </div>
  );
};
