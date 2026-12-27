import React, { useState, useMemo, useRef, useEffect } from 'react';
import {
  DispatchItem,
  DispatchQuery,
  ClientProject,
  BOM3MediaFile,
  DispatchItemPermissions,
} from '../../types';
import {
  User,
  FileText,
  Globe,
  RotateCcw,
  ExternalLink,
  ChevronLeft,
  ChevronRight,
  ChevronsLeft,
  ChevronsRight,
  CheckCircle2,
  Clock,
  MessageSquare,
  Truck,
  Image as ImageIcon,
  Video,
  Upload,
  AlertCircle,
  AlertTriangle,
  Eye,
  Pencil,
  Plus,
  Save,
  Send,
  Paperclip,
  Check,
  ChevronDown,
  ChevronUp,
  Filter,
  ShieldCheck,
  Trash2,
  X,
  XCircle,
  Lock,
  Camera,
  MapPin,
} from 'lucide-react';
import {
  addDispatchQuery,
  addDispatchQueryComment,
  createQueryRedispatch,
  fetchDispatchListWithPermissions,
  submitDispatchItemApprove,
  submitDispatchItemFieldCheck,
  submitDispatchItemReceivedStatus,
  submitDispatchQueriesBatch,
  submitDispatchQueryResolve,
  uploadDispatchItemStepMediaWithProgress,
  uploadDispatchQueryMediaWithProgress,
  uploadDispatchQueryResolveMediaWithProgress,
  UploadDispatchQueryMediaResult,
} from '../../services/clientApi';

const DISPATCH_QUERY_TYPES = [
  'Size Issue — Cut list Error',
  'Validation Error / Additional Requirement',
  'Material missing / damaged',
  'Scratch Issue',
] as const;

const IMAGE_EXTS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
const VIDEO_EXTS = ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
const ALLOWED_QUERY_FILE_EXTS = [...IMAGE_EXTS, ...VIDEO_EXTS, 'pdf'];
const ALLOWED_STEP_MEDIA_EXTS = [...IMAGE_EXTS, ...VIDEO_EXTS];

function getMediaKind(fileNameOrUrl?: string): 'image' | 'video' | 'pdf' | 'other' {
  if (!fileNameOrUrl) return 'other';
  const clean = fileNameOrUrl.split('?')[0].split('#')[0];
  const ext = clean.split('.').pop()?.toLowerCase() || '';
  if (IMAGE_EXTS.includes(ext)) return 'image';
  if (VIDEO_EXTS.includes(ext)) return 'video';
  if (ext === 'pdf') return 'pdf';
  return 'other';
}

function formatBytes(bytes: number): string {
  if (!bytes || bytes <= 0) return '0 KB';
  if (bytes >= 1024 * 1024) {
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
  }
  return `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

type DispatchStepTabId = 'step2' | 'step3' | 'step4' | 'step5' | 'step6' | 'overview';

interface StepMediaUploaderProps {
  authToken: string;
  designId: number | string;
  queryId?: number | string;
  clientId: number | string;
  step: 'approve' | 'field_check' | 'status' | 'resolve_query' | 'redispatch';
  required?: boolean;
  label: string;
  helperText?: string;
  uploadedFiles: BOM3MediaFile[];
  isUploading: boolean;
  onUploadingChange: (busy: boolean) => void;
  onUploadedChange: (files: BOM3MediaFile[]) => void;
  onPreview: (url: string, fileName: string, kind: 'image' | 'video' | 'pdf' | 'other') => void;
}

const StepMediaUploaderBox: React.FC<StepMediaUploaderProps> = ({
  authToken,
  designId,
  queryId,
  clientId,
  step,
  required = true,
  label,
  helperText,
  uploadedFiles,
  isUploading,
  onUploadingChange,
  onUploadedChange,
  onPreview,
}) => {
  const inputRef = useRef<HTMLInputElement | null>(null);
  const abortRef = useRef<AbortController | null>(null);
  const [progress, setProgress] = useState(0);
  const [statusText, setStatusText] = useState('');
  const [errorText, setErrorText] = useState('');
  const [lastSelectedFiles, setLastSelectedFiles] = useState<File[]>([]);

  useEffect(() => {
    return () => {
      if (abortRef.current) abortRef.current.abort();
    };
  }, []);

  const allowedExts = step === 'resolve_query' ? ALLOWED_QUERY_FILE_EXTS : ALLOWED_STEP_MEDIA_EXTS;

  const runUpload = async (fileList: File[]) => {
    if (abortRef.current) abortRef.current.abort();

    for (const f of fileList) {
      const ext = f.name.split('.').pop()?.toLowerCase() || '';
      if (!allowedExts.includes(ext)) {
        setErrorText(
          step === 'resolve_query'
            ? `Unsupported file: ${f.name}. Allowed: Images, Videos, or PDF.`
            : `Unsupported file: ${f.name}. Allowed: JPG, PNG, WEBP, GIF, MP4, MOV, WEBM, AVI, MKV.`
        );
        onUploadedChange([]);
        onUploadingChange(false);
        return;
      }
    }

    const controller = new AbortController();
    abortRef.current = controller;
    setLastSelectedFiles(fileList);
    setErrorText('');
    setProgress(0);
    setStatusText(`Uploading ${fileList.length} file(s)...`);
    onUploadedChange([]);
    onUploadingChange(true);

    const onProg = (pct: number, loaded: number, total: number) => {
      if (controller.signal.aborted) return;
      setProgress(pct);
      setStatusText(
        pct >= 100
          ? 'Processing upload on server...'
          : `Uploading ${pct}% (${formatBytes(loaded)} / ${formatBytes(total)})`
      );
    };

    const res =
      step === 'resolve_query'
        ? await uploadDispatchQueryResolveMediaWithProgress(
            authToken,
            fileList,
            queryId ?? designId,
            clientId,
            onProg,
            controller.signal
          )
        : await uploadDispatchItemStepMediaWithProgress(
            authToken,
            fileList,
            designId,
            clientId,
            step,
            onProg,
            controller.signal
          );

    if (controller.signal.aborted) return;
    onUploadingChange(false);

    if (res.status && res.files && res.files.length > 0) {
      setProgress(100);
      setStatusText(res.message || `${res.files.length} file(s) uploaded.`);
      onUploadedChange(res.files);
    } else {
      setProgress(0);
      setStatusText('');
      setErrorText(res.message || 'Upload failed. Please try again.');
      onUploadedChange([]);
    }
  };

  return (
    <div>
      <label className="block text-slate-700 font-bold mb-1">
        {label} {required && <span className="text-red-500">*</span>}
      </label>
      <div className="border border-slate-300 rounded-lg p-2.5 bg-slate-50/70 space-y-2">
        <input
          ref={inputRef}
          type="file"
          multiple
          accept={
            step === 'resolve_query'
              ? 'image/*,video/*,.pdf,.jpg,.jpeg,.png,.gif,.webp,.mp4,.mov,.webm,.avi,.mkv,.m4v,.3gp'
              : 'image/*,video/*,.jpg,.jpeg,.png,.gif,.webp,.mp4,.mov,.webm,.avi,.mkv,.m4v,.3gp'
          }
          onChange={(e) => {
            const files: File[] = e.target.files ? Array.from<File>(e.target.files) : [];
            if (files.length === 0) return;
            runUpload(files);
          }}
          className="block w-full text-xs text-slate-600 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-sky-50 file:text-sky-700 hover:file:bg-sky-100 cursor-pointer"
        />
        {helperText && <p className="text-[10px] text-slate-500">{helperText}</p>}

        {(isUploading || uploadedFiles.length > 0 || errorText) && (
          <div
            role="status"
            className={`rounded-md border p-2 space-y-1.5 ${
              errorText
                ? 'bg-red-50 border-red-200 text-red-700'
                : uploadedFiles.length > 0
                  ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                  : 'bg-sky-50 border-sky-200 text-sky-800'
            }`}
          >
            <div className="flex items-center justify-between gap-2 text-[11px] font-bold">
              <span className="flex items-center space-x-1.5 truncate">
                {isUploading && <Upload className="w-3.5 h-3.5 animate-pulse text-sky-600 shrink-0" />}
                {!isUploading && uploadedFiles.length > 0 && (
                  <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
                )}
                {errorText && <AlertCircle className="w-3.5 h-3.5 text-red-600 shrink-0" />}
                <span className="truncate">{errorText || statusText}</span>
              </span>
              {isUploading && <span className="font-mono shrink-0">{progress}%</span>}
            </div>

            {isUploading && (
              <progress
                value={progress}
                max={100}
                className="w-full h-2 accent-sky-600 rounded overflow-hidden"
              />
            )}

            {errorText && lastSelectedFiles.length > 0 && (
              <button
                type="button"
                onClick={() => runUpload(lastSelectedFiles)}
                className="text-[11px] font-bold text-red-700 underline hover:text-red-900 cursor-pointer"
              >
                Retry Upload
              </button>
            )}

            {uploadedFiles.length > 0 && (
              <div className="flex flex-wrap gap-1.5 pt-1">
                {uploadedFiles.map((f, idx) => {
                  const mediaUrl = f.url || f.path;
                  const kind = f.is_video ? 'video' : f.is_image ? 'image' : getMediaKind(f.fileName || mediaUrl);
                  return kind === 'image' ? (
                    <button
                      key={idx}
                      type="button"
                      onClick={() => onPreview(mediaUrl, f.fileName, 'image')}
                      className="w-12 h-12 rounded border border-emerald-300 overflow-hidden bg-white cursor-pointer"
                    >
                      <img src={mediaUrl} alt={f.fileName} className="w-full h-full object-cover" />
                    </button>
                  ) : kind === 'video' ? (
                    <button
                      key={idx}
                      type="button"
                      onClick={() => onPreview(mediaUrl, f.fileName, kind)}
                      className="px-2 py-1 rounded bg-purple-600 text-white text-[10px] font-bold flex items-center space-x-1 cursor-pointer"
                    >
                      <Video className="w-3 h-3" />
                      <span className="truncate max-w-[110px]">{f.fileName || 'Video'}</span>
                    </button>
                  ) : (
                    <a
                      key={idx}
                      href={mediaUrl}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="px-2 py-1 rounded bg-sky-600 text-white text-[10px] font-bold flex items-center space-x-1 cursor-pointer"
                    >
                      <FileText className="w-3 h-3" />
                      <span className="truncate max-w-[110px]">{f.fileName || 'File'}</span>
                    </a>
                  );
                })}
              </div>
            )}
          </div>
        )}
      </div>
    </div>
  );
};

interface DispatchSectionProps {
  dispatchItems: DispatchItem[];
  clients?: ClientProject[];
  client?: ClientProject;
  showAllClients?: boolean;
  authToken?: string;
  userPermissions?: DispatchItemPermissions | null;
  onPermissionsSync?: (perms: DispatchItemPermissions) => void;
  showToast?: (msg: string) => void;
  onRefresh?: () => Promise<void>;
}

export const DispatchSection: React.FC<DispatchSectionProps> = ({
  dispatchItems,
  clients = [],
  client,
  showAllClients = true,
  authToken = '',
  userPermissions = null,
  onPermissionsSync,
  showToast,
  onRefresh,
}) => {
  const [items, setItems] = useState<DispatchItem[]>(dispatchItems);
  const [perms, setPerms] = useState<DispatchItemPermissions | null>(userPermissions || null);

  useEffect(() => {
    setItems(dispatchItems);
  }, [dispatchItems]);

  useEffect(() => {
    if (userPermissions) {
      setPerms(userPermissions);
    }
  }, [userPermissions]);

  // Ensure live Operation Permissions are fetched whenever mobile Dispatch opens
  useEffect(() => {
    if (!authToken) return;
    let active = true;
    fetchDispatchListWithPermissions(authToken)
      .then((res) => {
        if (!active || !res.ok) return;
        setItems(res.items);
        if (res.permissions) {
          setPerms(res.permissions);
          onPermissionsSync?.(res.permissions);
        }
      })
      .catch(() => {});
    return () => {
      active = false;
    };
  }, [authToken]);

  const effectivePerms: DispatchItemPermissions = useMemo(() => {
    if (perms) return perms;
    return {
      is_admin: false,
      step1_photos: false,
      step2_approve: false,
      step3_field_check: false,
      step4_status: false,
      step5_query: false,
      step6_resolve_query: false,
      has_any_mobile_step: false,
    };
  }, [perms]);

  const availableTabs = useMemo(() => {
    const tabs: Array<{ id: DispatchStepTabId; label: string; shortLabel: string }> = [];
    if (effectivePerms.step2_approve) {
      tabs.push({ id: 'step2', label: 'Step 2: Accept Request', shortLabel: 'Accept' });
    }
    if (effectivePerms.step3_field_check) {
      tabs.push({ id: 'step3', label: 'Step 3: Field Check', shortLabel: 'Field Check' });
    }
    if (effectivePerms.step4_status) {
      tabs.push({ id: 'step4', label: 'Step 4: Dispatch Status', shortLabel: 'Status' });
    }
    if (effectivePerms.step5_query) {
      tabs.push({ id: 'step5', label: 'Step 5: Item Query', shortLabel: 'Item Query' });
    }
    if (effectivePerms.step6_resolve_query) {
      tabs.push({ id: 'step6', label: 'Step 6: Resolve Query', shortLabel: 'Resolve Query' });
    }
    if (effectivePerms.step1_photos || tabs.length > 1) {
      tabs.push({ id: 'overview', label: 'All Items Overview', shortLabel: 'All Items' });
    }
    return tabs;
  }, [effectivePerms]);

  const [activeStepTab, setActiveStepTab] = useState<DispatchStepTabId>('step2');

  useEffect(() => {
    if (availableTabs.length > 0 && !availableTabs.some((t) => t.id === activeStepTab)) {
      setActiveStepTab(availableTabs[0].id);
    }
  }, [availableTabs, activeStepTab]);

  const [dataMode, setDataMode] = useState<'all' | 'clientWise'>(
    showAllClients ? 'all' : 'clientWise'
  );

  const [selectedClientFilterId, setSelectedClientFilterId] = useState<string>(
    client?.id || ''
  );

  React.useEffect(() => {
    if (client) {
      setSelectedClientFilterId(client.id);
    }
    setDataMode(showAllClients ? 'all' : 'clientWise');
  }, [client, showAllClients]);

  // Filters state
  const [isFilterExpanded, setIsFilterExpanded] = useState(false);
  const [searchQuery, setSearchQuery] = useState('');
  const [statusFilter, setStatusFilter] = useState('All');
  const [isReceivedFilter, setIsReceivedFilter] = useState('All');
  const [fromDate, setFromDate] = useState('');
  const [toDate, setToDate] = useState('');

  const [activeSearch, setActiveSearch] = useState('');
  const [activeStatus, setActiveStatus] = useState('All');
  const [activeIsReceived, setActiveIsReceived] = useState('All');
  const [activeFromDate, setActiveFromDate] = useState('');
  const [activeToDate, setActiveToDate] = useState('');

  const [isRefreshing, setIsRefreshing] = useState(false);

  // Pagination
  const [currentPage, setCurrentPage] = useState<number>(1);
  const [itemsPerPage] = useState<number>(10);

  // Expanded queries card IDs
  const [expandedQueriesItemIds, setExpandedQueriesItemIds] = useState<Set<string | number>>(
    new Set()
  );

  // Expanded dispatch card IDs (all cards collapsed by default on mobile)
  const [expandedCardIds, setExpandedCardIds] = useState<Set<string | number>>(new Set());

  const toggleCardExpand = (itemId: string | number) => {
    setExpandedCardIds((prev) => {
      const next = new Set(prev);
      if (next.has(itemId)) {
        next.delete(itemId);
      } else {
        next.add(itemId);
      }
      return next;
    });
  };

  // Modal 1: Add Query Modal (Batch multi-query + Unsaved Close Guard)
  const [queryModalItem, setQueryModalItem] = useState<DispatchItem | null>(null);
  const [queryType, setQueryType] = useState('');
  const [boxNo, setBoxNo] = useState('');
  const [receivedSize, setReceivedSize] = useState('');
  const [requiredSize, setRequiredSize] = useState('');
  const [boxNoOrArea, setBoxNoOrArea] = useState('');
  const [reasonOfRequirement, setReasonOfRequirement] = useState('');
  const [queryRemark, setQueryRemark] = useState('');
  const [selectedFile, setSelectedFile] = useState<File | null>(null);
  const [localPreviewUrl, setLocalPreviewUrl] = useState('');
  const [uploadState, setUploadState] = useState<'idle' | 'uploading' | 'done' | 'error'>('idle');
  const [uploadProgress, setUploadProgress] = useState(0);
  const [uploadLoadedBytes, setUploadLoadedBytes] = useState(0);
  const [uploadTotalBytes, setUploadTotalBytes] = useState(0);
  const [uploadStatusText, setUploadStatusText] = useState('');
  const [uploadError, setUploadError] = useState('');
  const [uploadedMedia, setUploadedMedia] = useState<UploadDispatchQueryMediaResult | null>(null);
  const [queryFormError, setQueryFormError] = useState('');
  const [dqBatchWarning, setDqBatchWarning] = useState('');
  const [isSubmittingQuery, setIsSubmittingQuery] = useState(false);
  const [dqSavedQueries, setDqSavedQueries] = useState<Array<{
    queryType: string;
    boxNo: string;
    boxNoOrArea: string;
    receivedSize: string;
    requiredSize: string;
    reasonOfRequirement: string;
    remarks: string;
    uploadedFileName: string;
    origName: string;
    fileUrl: string;
    isImage?: boolean;
    isVideo?: boolean;
  }>>([]);
  const [dqEditingIndex, setDqEditingIndex] = useState<number | null>(null);
  const [dqEditorOpen, setDqEditorOpen] = useState<boolean>(true);
  const [dqShowCloseConfirm, setDqShowCloseConfirm] = useState<boolean>(false);

  const uploadAbortRef = useRef<AbortController | null>(null);
  const queryDialogRef = useRef<HTMLDialogElement | null>(null);
  const fileInputRef = useRef<HTMLInputElement | null>(null);
  const dqKeepEditingBtnRef = useRef<HTMLButtonElement | null>(null);
  const dqTypeSelectRef = useRef<HTMLSelectElement | null>(null);

  // Media preview modal (video / image)
  const [previewMedia, setPreviewMedia] = useState<{
    url: string;
    fileName: string;
    kind: 'image' | 'video' | 'pdf' | 'other';
  } | null>(null);
  const previewDialogRef = useRef<HTMLDialogElement | null>(null);

  useEffect(() => {
    const el = queryDialogRef.current;
    if (!el) return;
    if (queryModalItem) {
      if (!el.open) el.showModal();
    } else if (el.open) {
      el.close();
    }
  }, [queryModalItem]);

  useEffect(() => {
    const el = previewDialogRef.current;
    if (!el) return;
    if (previewMedia) {
      if (!el.open) el.showModal();
    } else if (el.open) {
      el.close();
    }
  }, [previewMedia]);

  useEffect(() => {
    return () => {
      if (uploadAbortRef.current) {
        uploadAbortRef.current.abort();
      }
    };
  }, []);

  useEffect(() => {
    return () => {
      if (localPreviewUrl) {
        URL.revokeObjectURL(localPreviewUrl);
      }
    };
  }, [localPreviewUrl]);

  const resetQueryFormState = () => {
    if (uploadAbortRef.current) {
      uploadAbortRef.current.abort();
      uploadAbortRef.current = null;
    }
    setDqEditingIndex(null);
    setQueryType('');
    setBoxNo('');
    setReceivedSize('');
    setRequiredSize('');
    setBoxNoOrArea('');
    setReasonOfRequirement('');
    setQueryRemark('');
    setSelectedFile(null);
    setLocalPreviewUrl('');
    setUploadState('idle');
    setUploadProgress(0);
    setUploadLoadedBytes(0);
    setUploadTotalBytes(0);
    setUploadStatusText('');
    setUploadError('');
    setUploadedMedia(null);
    setQueryFormError('');
    setDqBatchWarning('');
    if (fileInputRef.current) {
      fileInputRef.current.value = '';
    }
  };

  const hasUnsavedDqDraft = () => {
    if (!dqEditorOpen) return false;
    return Boolean(
      uploadState === 'uploading' ||
      queryType.trim() ||
      boxNo.trim() ||
      receivedSize.trim() ||
      requiredSize.trim() ||
      boxNoOrArea.trim() ||
      reasonOfRequirement.trim() ||
      queryRemark.trim() ||
      uploadedMedia?.file_name
    );
  };

  const openAddQueryModal = (item: DispatchItem) => {
    resetQueryFormState();
    setDqSavedQueries([]);
    setDqEditorOpen(true);
    setDqShowCloseConfirm(false);
    setQueryModalItem(item);
  };

  const forceCloseAddQueryModal = () => {
    resetQueryFormState();
    setDqSavedQueries([]);
    setDqEditorOpen(true);
    setDqShowCloseConfirm(false);
    setQueryModalItem(null);
  };

  const requestCloseAddQueryModal = () => {
    if (isSubmittingQuery) return;
    if (dqSavedQueries.length > 0 || hasUnsavedDqDraft()) {
      setDqShowCloseConfirm(true);
      requestAnimationFrame(() => dqKeepEditingBtnRef.current?.focus());
      return;
    }
    forceCloseAddQueryModal();
  };

  const handleAddNewDqClick = () => {
    setDqShowCloseConfirm(false);
    setDqBatchWarning('');
    if (dqEditorOpen && hasUnsavedDqDraft()) {
      setQueryFormError('Please click "Save Query" or "Discard Draft" on the current query before adding another query.');
      return;
    }
    resetQueryFormState();
    setDqEditorOpen(true);
    requestAnimationFrame(() => dqTypeSelectRef.current?.focus());
  };

  const handleDiscardDqDraft = () => {
    resetQueryFormState();
    if (dqSavedQueries.length > 0) {
      setDqEditorOpen(false);
    } else {
      setDqEditorOpen(true);
    }
  };

  const handleSaveDqEntry = () => {
    setQueryFormError('');
    setDqBatchWarning('');

    if (!DISPATCH_QUERY_TYPES.includes(queryType as any)) {
      setQueryFormError('Please select a Query Type.');
      dqTypeSelectRef.current?.focus();
      return;
    }
    if (queryType === 'Size Issue — Cut list Error') {
      if (!boxNo.trim() || !receivedSize.trim() || !requiredSize.trim()) {
        setQueryFormError('Please fill Box No, Received Size, and Required Size.');
        return;
      }
    } else if (queryType === 'Validation Error / Additional Requirement') {
      if (!boxNoOrArea.trim() || !reasonOfRequirement.trim() || !requiredSize.trim()) {
        setQueryFormError('Please fill Box No or Area, Reason of Requirement, and Required Size.');
        return;
      }
    }
    if (!queryRemark.trim()) {
      setQueryFormError('Please enter Remarks.');
      return;
    }
    if (uploadState === 'uploading') {
      setQueryFormError('Please wait for the file upload to complete before saving.');
      return;
    }
    if (uploadState !== 'done' || !uploadedMedia?.file_name) {
      setQueryFormError('Upload File is mandatory. Please select an image, video, or PDF and wait until upload finishes.');
      return;
    }

    const entry = {
      queryType,
      boxNo: queryType === 'Size Issue — Cut list Error' ? boxNo.trim() : '',
      boxNoOrArea: queryType === 'Validation Error / Additional Requirement' ? boxNoOrArea.trim() : '',
      receivedSize: queryType === 'Size Issue — Cut list Error' ? receivedSize.trim() : '',
      requiredSize:
        queryType === 'Size Issue — Cut list Error' || queryType === 'Validation Error / Additional Requirement'
          ? requiredSize.trim()
          : '',
      reasonOfRequirement: queryType === 'Validation Error / Additional Requirement' ? reasonOfRequirement.trim() : '',
      remarks: queryRemark.trim(),
      uploadedFileName: uploadedMedia.file_name,
      origName: uploadedMedia.orig_name || selectedFile?.name || uploadedMedia.file_name,
      fileUrl: uploadedMedia.file_url || localPreviewUrl || '',
      isImage: uploadedMedia.is_image,
      isVideo: uploadedMedia.is_video,
    };

    setDqSavedQueries((prev) => {
      if (dqEditingIndex !== null && dqEditingIndex >= 0 && dqEditingIndex < prev.length) {
        return prev.map((existing, i) => (i === dqEditingIndex ? entry : existing));
      }
      return [...prev, entry];
    });

    resetQueryFormState();
    setDqEditorOpen(false);
  };

  const handleEditDqSaved = (idx: number) => {
    const item = dqSavedQueries[idx];
    if (!item) return;
    if (uploadAbortRef.current) {
      uploadAbortRef.current.abort();
      uploadAbortRef.current = null;
    }
    setDqShowCloseConfirm(false);
    setDqBatchWarning('');
    setQueryFormError('');
    setDqEditingIndex(idx);
    setDqEditorOpen(true);
    setQueryType(item.queryType);
    setBoxNo(item.boxNo);
    setBoxNoOrArea(item.boxNoOrArea);
    setReceivedSize(item.receivedSize);
    setRequiredSize(item.requiredSize);
    setReasonOfRequirement(item.reasonOfRequirement);
    setQueryRemark(item.remarks);
    setSelectedFile(null);
    setLocalPreviewUrl(item.fileUrl || '');
    setUploadedMedia({
      status: true,
      file_name: item.uploadedFileName,
      orig_name: item.origName,
      file_url: item.fileUrl,
      is_image: item.isImage,
      is_video: item.isVideo,
      message: 'Uploaded',
    });
    setUploadState('done');
    setUploadProgress(100);
    setUploadStatusText(`Attached (${item.origName || item.uploadedFileName})`);
    setUploadError('');
    if (fileInputRef.current) {
      fileInputRef.current.value = '';
    }
    requestAnimationFrame(() => dqTypeSelectRef.current?.focus());
  };

  const handleRemoveDqSaved = (idx: number) => {
    setDqSavedQueries((prev) => {
      const next = prev.filter((_, i) => i !== idx);
      if (dqEditingIndex === idx) {
        resetQueryFormState();
        setDqEditorOpen(next.length === 0);
      } else if (dqEditingIndex !== null && dqEditingIndex > idx) {
        setDqEditingIndex(dqEditingIndex - 1);
      }
      if (next.length === 0) {
        setDqEditorOpen(true);
      }
      return next;
    });
  };

  const handleQueryTypeChange = (nextType: string) => {
    setQueryType(nextType);
    setQueryFormError('');
    // Reset inactive conditional fields so stale inputs never leak
    if (nextType !== 'Size Issue — Cut list Error') {
      setBoxNo('');
      setReceivedSize('');
    }
    if (nextType !== 'Validation Error / Additional Requirement') {
      setBoxNoOrArea('');
      setReasonOfRequirement('');
    }
    if (nextType !== 'Size Issue — Cut list Error' && nextType !== 'Validation Error / Additional Requirement') {
      setRequiredSize('');
    }
  };

  const startMediaUpload = async (file: File, targetItem: DispatchItem) => {
    if (uploadAbortRef.current) {
      uploadAbortRef.current.abort();
    }

    const ext = file.name.split('.').pop()?.toLowerCase() || '';
    if (!ALLOWED_QUERY_FILE_EXTS.includes(ext)) {
      setSelectedFile(null);
      setLocalPreviewUrl('');
      setUploadedMedia(null);
      setUploadState('error');
      setUploadProgress(0);
      setUploadError(
        'Invalid file type. Allowed: Images (JPG, PNG, WEBP, GIF), Videos (MP4, MOV, WEBM, AVI, MKV), or PDF.'
      );
      return;
    }

    const controller = new AbortController();
    uploadAbortRef.current = controller;

    const dispatchId = targetItem.id;
    const clientId = targetItem.client_id || targetItem.clientId || '';
    const objectUrl = URL.createObjectURL(file);

    setSelectedFile(file);
    setLocalPreviewUrl(objectUrl);
    setUploadedMedia(null);
    setUploadError('');
    setQueryFormError('');
    setUploadState('uploading');
    setUploadProgress(0);
    setUploadLoadedBytes(0);
    setUploadTotalBytes(file.size);
    setUploadStatusText(`Uploading 0% (0 KB / ${formatBytes(file.size)})`);

    const res = await uploadDispatchQueryMediaWithProgress(
      authToken,
      file,
      dispatchId,
      clientId,
      (pct, loaded, total) => {
        if (controller.signal.aborted) return;
        setUploadProgress(pct);
        setUploadLoadedBytes(loaded);
        setUploadTotalBytes(total);
        setUploadStatusText(
          pct >= 100
            ? 'Processing uploaded file on server...'
            : `Uploading ${pct}% (${formatBytes(loaded)} / ${formatBytes(total)})`
        );
      },
      controller.signal
    );

    if (controller.signal.aborted) {
      return;
    }

    if (res.status && res.file_name) {
      setUploadedMedia(res);
      setUploadState('done');
      setUploadProgress(100);
      setUploadStatusText(`Uploaded & processed (${file.name})`);
    } else {
      setUploadedMedia(null);
      setUploadState('error');
      setUploadProgress(0);
      setUploadError(res.message || 'File upload failed. Please try again.');
    }
  };

  const handleQueryFileChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file || !queryModalItem) return;
    startMediaUpload(file, queryModalItem);
  };

  const isQueryEntryReady = useMemo(() => {
    if (isSubmittingQuery || uploadState === 'uploading') return false;
    if (!DISPATCH_QUERY_TYPES.includes(queryType as any)) return false;
    if (queryType === 'Size Issue — Cut list Error') {
      if (!boxNo.trim() || !receivedSize.trim() || !requiredSize.trim()) return false;
    } else if (queryType === 'Validation Error / Additional Requirement') {
      if (!boxNoOrArea.trim() || !reasonOfRequirement.trim() || !requiredSize.trim()) return false;
    }
    if (!queryRemark.trim()) return false;
    if (uploadState !== 'done' || !uploadedMedia?.file_name) return false;
    return true;
  }, [
    isSubmittingQuery,
    uploadState,
    queryType,
    boxNo,
    receivedSize,
    requiredSize,
    boxNoOrArea,
    reasonOfRequirement,
    queryRemark,
    uploadedMedia,
  ]);

  // Modal 2: Step 2 Approve / Reject Request Modal
  const [approveModalItem, setApproveModalItem] = useState<DispatchItem | null>(null);
  const [approveDecision, setApproveDecision] = useState<'Approved' | 'Reject'>('Approved');
  const [approveRemark, setApproveRemark] = useState('');
  const [approveMedia, setApproveMedia] = useState<BOM3MediaFile[]>([]);
  const [approveUploading, setApproveUploading] = useState(false);
  const [approveSubmitting, setApproveSubmitting] = useState(false);
  const [approveError, setApproveError] = useState('');
  const [approveModalNonce, setApproveModalNonce] = useState(0);
  const approveDialogRef = useRef<HTMLDialogElement | null>(null);

  // Modal 3: Step 3 Field Dispatcher Check Modal
  const [fieldModalItem, setFieldModalItem] = useState<DispatchItem | null>(null);
  const [fieldRemark, setFieldRemark] = useState('');
  const [fieldMedia, setFieldMedia] = useState<BOM3MediaFile[]>([]);
  const [fieldUploading, setFieldUploading] = useState(false);
  const [fieldSubmitting, setFieldSubmitting] = useState(false);
  const [fieldError, setFieldError] = useState('');
  const [fieldModalNonce, setFieldModalNonce] = useState(0);
  const fieldDialogRef = useRef<HTMLDialogElement | null>(null);

  // Modal 4: Step 4 Dispatch Status (Item Received) Modal
  const [statusModalItem, setStatusModalItem] = useState<DispatchItem | null>(null);
  const [receivedChoice, setReceivedChoice] = useState<'Select' | 'Yes' | 'No'>('Select');
  const [receivedDate, setReceivedDate] = useState('');
  const [receivedMedia, setReceivedMedia] = useState<BOM3MediaFile[]>([]);
  const [receivedUploading, setReceivedUploading] = useState(false);
  const [receivedSubmitting, setReceivedSubmitting] = useState(false);
  const [receivedError, setReceivedError] = useState('');
  const [statusModalNonce, setStatusModalNonce] = useState(0);
  const statusDialogRef = useRef<HTMLDialogElement | null>(null);

  // Modal 5: Step 6 Resolve / Re-Dispatch Item Query Modal
  const [resolveTarget, setResolveTarget] = useState<{ item: DispatchItem; query: DispatchQuery } | null>(null);
  const [resolutionAction, setResolutionAction] = useState<'resolve' | 'redispatch'>('resolve');
  const [resolveRemarks, setResolveRemarks] = useState('');
  const [resolveMedia, setResolveMedia] = useState<BOM3MediaFile[]>([]);
  const [resolveUploading, setResolveUploading] = useState(false);
  const [resolveSubmitting, setResolveSubmitting] = useState(false);
  const [resolveError, setResolveError] = useState('');
  const [resolveModalNonce, setResolveModalNonce] = useState(0);
  const resolveDialogRef = useRef<HTMLDialogElement | null>(null);

  // Modal 6: Add Query Comment Modal
  const [commentTarget, setCommentTarget] = useState<{ item: DispatchItem; query: DispatchQuery } | null>(null);
  const [commentText, setCommentText] = useState('');
  const [commentMedia, setCommentMedia] = useState<BOM3MediaFile[]>([]);
  const [commentUploading, setCommentUploading] = useState(false);
  const [commentSubmitting, setCommentSubmitting] = useState(false);
  const [commentError, setCommentError] = useState('');
  const [commentModalNonce, setCommentModalNonce] = useState(0);
  const commentDialogRef = useRef<HTMLDialogElement | null>(null);

  // Modal 7: Step 1 Upload Re-Dispatch Against Query Modal
  const [redispatchTarget, setRedispatchTarget] = useState<{ item: DispatchItem; query: DispatchQuery } | null>(null);
  const [redispatchMedia, setRedispatchMedia] = useState<BOM3MediaFile[]>([]);
  const [redispatchUploading, setRedispatchUploading] = useState(false);
  const [redispatchSubmitting, setRedispatchSubmitting] = useState(false);
  const [redispatchError, setRedispatchError] = useState('');
  const [redispatchModalNonce, setRedispatchModalNonce] = useState(0);
  const redispatchDialogRef = useRef<HTMLDialogElement | null>(null);

  useEffect(() => {
    const el = approveDialogRef.current;
    if (!el) return;
    if (approveModalItem) {
      if (!el.open) el.showModal();
    } else if (el.open) el.close();
  }, [approveModalItem]);

  useEffect(() => {
    const el = fieldDialogRef.current;
    if (!el) return;
    if (fieldModalItem) {
      if (!el.open) el.showModal();
    } else if (el.open) el.close();
  }, [fieldModalItem]);

  useEffect(() => {
    const el = statusDialogRef.current;
    if (!el) return;
    if (statusModalItem) {
      if (!el.open) el.showModal();
    } else if (el.open) el.close();
  }, [statusModalItem]);

  useEffect(() => {
    const el = resolveDialogRef.current;
    if (!el) return;
    if (resolveTarget) {
      if (!el.open) el.showModal();
    } else if (el.open) el.close();
  }, [resolveTarget]);

  useEffect(() => {
    const el = commentDialogRef.current;
    if (!el) return;
    if (commentTarget) {
      if (!el.open) el.showModal();
    } else if (el.open) el.close();
  }, [commentTarget]);

  useEffect(() => {
    const el = redispatchDialogRef.current;
    if (!el) return;
    if (redispatchTarget) {
      if (!el.open) el.showModal();
    } else if (el.open) el.close();
  }, [redispatchTarget]);

  // Remarks state for section
  const [remarkInput, setRemarkInput] = useState('');
  const [remarksList, setRemarksList] = useState<string[]>([]);

  // Unique client list
  const uniqueClients = useMemo(() => {
    const map = new Map<string, { id: string; name: string; address?: string; projectManager?: string }>();
    if (client) {
      map.set(client.id, {
        id: client.id,
        name: client.name,
        address: client.address,
        projectManager: client.assignedTeam?.projectManager,
      });
    }
    clients.forEach((c) => {
      if (c.id && !map.has(c.id)) {
        map.set(c.id, {
          id: c.id,
          name: c.name,
          address: c.address,
          projectManager: c.assignedTeam?.projectManager,
        });
      }
    });
    items.forEach((item) => {
      if (!item.clientId) return;
      const existing = map.get(item.clientId);
      if (!existing) {
        map.set(item.clientId, {
          id: item.clientId,
          name: item.clientName || 'Client ' + item.clientId,
          address: item.client_address || '',
          projectManager: item.project_manager || '',
        });
      } else {
        if (!existing.address && item.client_address) existing.address = item.client_address;
        if (!existing.projectManager && item.project_manager) existing.projectManager = item.project_manager;
      }
    });
    return Array.from(map.values());
  }, [items, clients, client]);

  const handleFilter = () => {
    setActiveSearch(searchQuery);
    setActiveStatus(statusFilter);
    setActiveIsReceived(isReceivedFilter);
    setActiveFromDate(fromDate);
    setActiveToDate(toDate);
    setCurrentPage(1);
  };

  const handleReset = () => {
    setSearchQuery('');
    setStatusFilter('All');
    setIsReceivedFilter('All');
    setFromDate('');
    setToDate('');
    setActiveSearch('');
    setActiveStatus('All');
    setActiveIsReceived('All');
    setActiveFromDate('');
    setActiveToDate('');
    setCurrentPage(1);
  };

  const handleRefreshClick = async () => {
    if (onRefresh) {
      setIsRefreshing(true);
      try {
        await onRefresh();
        showToast?.('Dispatch list updated from CRM.');
      } catch (err) {
        console.error('Refresh error:', err);
      } finally {
        setIsRefreshing(false);
      }
    }
  };

  const toggleQueries = (itemId: string | number) => {
    setExpandedQueriesItemIds((prev) => {
      const next = new Set(prev);
      if (next.has(itemId)) {
        next.delete(itemId);
      } else {
        next.add(itemId);
      }
      return next;
    });
  };

  // Add dispatch queries batch submit
  const handleQuerySubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!queryModalItem) return;

    setDqBatchWarning('');
    if (uploadState === 'uploading') {
      setDqBatchWarning('A file upload is still in progress. Please wait for it to finish.');
      return;
    }
    if (dqEditorOpen && hasUnsavedDqDraft()) {
      setDqBatchWarning('You have an unsaved query draft open below. Please click "Save Query" to include it, or "Discard Draft" before submitting.');
      return;
    }
    if (dqSavedQueries.length === 0) {
      setDqBatchWarning('Please save at least one query using the "Save Query" button before submitting.');
      return;
    }

    const dispatchId = queryModalItem.id;
    const clientId = queryModalItem.client_id || queryModalItem.clientId || '';

    setIsSubmittingQuery(true);
    try {
      const res = await submitDispatchQueriesBatch(authToken, {
        dispatchId,
        clientId,
        queries: dqSavedQueries.map((q) => ({
          queryType: q.queryType,
          boxNo: q.boxNo || undefined,
          boxNoOrArea: q.boxNoOrArea || undefined,
          receivedSize: q.receivedSize || undefined,
          requiredSize: q.requiredSize || undefined,
          reasonOfRequirement: q.reasonOfRequirement || undefined,
          remarks: q.remarks,
          uploadedFileName: q.uploadedFileName,
        })),
      });

      if (res && res.status) {
        showToast?.(res.message || 'Dispatch queries added successfully!');
        const returnedList: any[] = Array.isArray(res.items)
          ? res.items
          : Array.isArray(res.data)
            ? res.data
            : res.data
              ? [res.data]
              : [];

        const newQueryEntries: DispatchQuery[] =
          returnedList.length > 0
            ? returnedList.map((r) => ({
                id: r.id || Math.random(),
                dispatch_id: r.dispatch_id || dispatchId,
                client_id: r.client_id || clientId,
                query_type: r.query_type || '',
                box_no: r.box_no || '',
                received_size: r.received_size || '',
                required_size: r.required_size || '',
                reason_of_requirement: r.reason_of_requirement || '',
                remarks: r.remarks || '',
                uploaded_by: r.uploaded_by,
                uploaded_by_name: r.uploaded_by_name || 'Me',
                file_name: r.file_name || '',
                file_url: r.file_url || '',
                created_date: r.created_date || new Date().toISOString().slice(0, 19).replace('T', ' '),
              }))
            : dqSavedQueries.map((q) => ({
                id: Math.random(),
                dispatch_id: dispatchId,
                client_id: clientId,
                query_type: q.queryType,
                box_no: q.boxNo || q.boxNoOrArea || '',
                received_size: q.receivedSize || '',
                required_size: q.requiredSize || '',
                reason_of_requirement: q.reasonOfRequirement || '',
                remarks: q.remarks,
                uploaded_by_name: 'Me',
                file_name: q.uploadedFileName,
                file_url: q.fileUrl || '',
                created_date: new Date().toISOString().slice(0, 19).replace('T', ' '),
              }));

        setItems((prev) =>
          prev.map((i) => {
            if (i.id === dispatchId) {
              const updatedQueries = [...newQueryEntries, ...(i.queries || [])];
              return {
                ...i,
                queries: updatedQueries,
                total_queries: updatedQueries.length,
              };
            }
            return i;
          })
        );

        setExpandedQueriesItemIds((prev) => new Set(prev).add(dispatchId));
        forceCloseAddQueryModal();

        if (onRefresh) {
          onRefresh();
        }
      } else {
        setDqBatchWarning(res?.message || 'Failed to add dispatch queries. Please try again.');
      }
    } catch (err: any) {
      console.error('Add dispatch queries error:', err);
      setDqBatchWarning('Error submitting queries: ' + (err?.message || 'Network error'));
    } finally {
      setIsSubmittingQuery(false);
    }
  };

  const getNumericClientId = (item: DispatchItem): number | string => {
    return item.client_id || String(item.clientId || '').replace(/\D/g, '') || '';
  };

  const openApproveModal = (item: DispatchItem) => {
    setApproveModalItem(item);
    setApproveDecision('Approved');
    setApproveRemark('');
    setApproveMedia([]);
    setApproveUploading(false);
    setApproveError('');
    setApproveModalNonce((n) => n + 1);
  };

  const openFieldCheckModal = (item: DispatchItem) => {
    setFieldModalItem(item);
    setFieldRemark('');
    setFieldMedia([]);
    setFieldUploading(false);
    setFieldError('');
    setFieldModalNonce((n) => n + 1);
  };

  const openStatusModal = (item: DispatchItem) => {
    setStatusModalItem(item);
    setReceivedChoice('Select');
    setReceivedDate('');
    setReceivedMedia([]);
    setReceivedUploading(false);
    setReceivedError('');
    setStatusModalNonce((n) => n + 1);
  };

  const handleApproveSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!approveModalItem) return;
    setApproveError('');
    if (approveUploading) {
      setApproveError('Please wait for file upload to finish.');
      return;
    }
    if (approveDecision === 'Approved' && approveMedia.length === 0) {
      setApproveError('Please upload at least one photo or video before accepting.');
      return;
    }
    if (approveDecision === 'Reject' && !approveRemark.trim()) {
      setApproveError('Please enter rejection remarks.');
      return;
    }

    setApproveSubmitting(true);
    try {
      const res = await submitDispatchItemApprove(authToken, {
        designId: approveModalItem.id,
        clientId: getNumericClientId(approveModalItem),
        status: approveDecision,
        remark: approveRemark.trim(),
        approveMedia,
      });
      if (res.status) {
        showToast?.(res.message);
        setApproveModalItem(null);
        await handleRefreshClick();
      } else {
        setApproveError(res.message);
      }
    } finally {
      setApproveSubmitting(false);
    }
  };

  const handleFieldCheckSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!fieldModalItem) return;
    setFieldError('');
    if (fieldUploading) {
      setFieldError('Please wait for file upload to finish.');
      return;
    }
    if (fieldMedia.length === 0) {
      setFieldError('Please upload at least one Field Check photo or video.');
      return;
    }
    if (!fieldRemark.trim()) {
      setFieldError('Please enter Field Dispatch check remarks.');
      return;
    }

    setFieldSubmitting(true);
    try {
      const res = await submitDispatchItemFieldCheck(authToken, {
        designId: fieldModalItem.id,
        clientId: getNumericClientId(fieldModalItem),
        fieldDispatchRemark: fieldRemark.trim(),
        fieldDispatchMedia: fieldMedia,
      });
      if (res.status) {
        showToast?.(res.message);
        setFieldModalItem(null);
        await handleRefreshClick();
      } else {
        setFieldError(res.message);
      }
    } finally {
      setFieldSubmitting(false);
    }
  };

  const handleStatusUpdate = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!statusModalItem || receivedChoice === 'Select') return;
    setReceivedError('');

    if (receivedUploading) {
      setReceivedError('Please wait for upload to complete.');
      return;
    }
    const isReceivedVal: 0 | 1 = receivedChoice === 'Yes' ? 1 : 0;
    if (isReceivedVal === 1 && receivedMedia.length === 0) {
      setReceivedError('Please upload at least one photo or video before marking item Received.');
      return;
    }

    setReceivedSubmitting(true);
    try {
      const res = await submitDispatchItemReceivedStatus(authToken, {
        designId: statusModalItem.id,
        clientId: getNumericClientId(statusModalItem),
        isReceived: isReceivedVal,
        receivedDate: receivedDate || undefined,
        receivedMedia,
      });
      if (res.status) {
        showToast?.(res.message);
        setStatusModalItem(null);
        await handleRefreshClick();
      } else {
        setReceivedError(res.message);
      }
    } finally {
      setReceivedSubmitting(false);
    }
  };

  const openResolveQueryModal = (item: DispatchItem, query: DispatchQuery) => {
    setResolveTarget({ item, query });
    setResolutionAction('resolve');
    setResolveRemarks('');
    setResolveMedia([]);
    setResolveUploading(false);
    setResolveError('');
    setResolveModalNonce((n) => n + 1);
  };

  const openCommentQueryModal = (item: DispatchItem, query: DispatchQuery) => {
    setCommentTarget({ item, query });
    setCommentText('');
    setCommentMedia([]);
    setCommentUploading(false);
    setCommentError('');
    setCommentModalNonce((n) => n + 1);
  };

  const openRedispatchUploadModal = (item: DispatchItem, query: DispatchQuery) => {
    setRedispatchTarget({ item, query });
    setRedispatchMedia([]);
    setRedispatchUploading(false);
    setRedispatchError('');
    setRedispatchModalNonce((n) => n + 1);
  };

  const handleResolveQuerySubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!resolveTarget) return;
    setResolveError('');
    if (resolveUploading) {
      setResolveError('Please wait for proof upload to complete.');
      return;
    }
    if (!resolveRemarks.trim()) {
      setResolveError('Please enter a Comment / Remarks.');
      return;
    }

    setResolveSubmitting(true);
    try {
      const res = await submitDispatchQueryResolve(authToken, {
        queryId: resolveTarget.query.id,
        clientId: getNumericClientId(resolveTarget.item),
        resolveRemarks: resolveRemarks.trim(),
        resolutionAction,
        resolveMedia,
      });
      if (res.status) {
        showToast?.(res.message);
        setResolveTarget(null);
        await handleRefreshClick();
      } else {
        setResolveError(res.message);
      }
    } finally {
      setResolveSubmitting(false);
    }
  };

  const handleCommentQuerySubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!commentTarget) return;
    setCommentError('');
    if (commentUploading) {
      setCommentError('Please wait for attachment upload to complete.');
      return;
    }
    if (!commentText.trim()) {
      setCommentError('Please enter a comment.');
      return;
    }

    setCommentSubmitting(true);
    try {
      const res = await addDispatchQueryComment(authToken, {
        queryId: commentTarget.query.id,
        clientId: getNumericClientId(commentTarget.item),
        commentText: commentText.trim(),
        commentMedia,
      });
      if (res.status) {
        showToast?.(res.message);
        setCommentTarget(null);
        await handleRefreshClick();
      } else {
        setCommentError(res.message);
      }
    } finally {
      setCommentSubmitting(false);
    }
  };

  const handleRedispatchUploadSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!redispatchTarget) return;
    setRedispatchError('');
    if (redispatchUploading) {
      setRedispatchError('Please wait for Re-Dispatch media upload to complete.');
      return;
    }
    if (redispatchMedia.length === 0) {
      setRedispatchError('Please upload at least one photo or video for Re-Dispatch.');
      return;
    }

    setRedispatchSubmitting(true);
    try {
      const res = await createQueryRedispatch(authToken, {
        queryId: redispatchTarget.query.id,
        clientId: getNumericClientId(redispatchTarget.item),
        uploadMedia: redispatchMedia,
      });
      if (res.status) {
        showToast?.(res.message);
        setRedispatchTarget(null);
        await handleRefreshClick();
      } else {
        setRedispatchError(res.message);
      }
    } finally {
      setRedispatchSubmitting(false);
    }
  };

  const handleAddRemark = () => {
    if (remarkInput.trim()) {
      setRemarksList([remarkInput.trim(), ...remarksList]);
      setRemarkInput('');
    }
  };

  const filteredItems = useMemo(() => {
    let list = items;

    if (dataMode === 'clientWise') {
      const activeClientObj = uniqueClients.find((c) => c.id === selectedClientFilterId) || client;
      list = list.filter((i) => {
        if (!activeClientObj) return false;
        const itemSrId = (i.clientId || i.client_sr_id || '').toLowerCase();
        const itemNumId = i.client_id ? String(i.client_id) : itemSrId.replace(/\D/g, '');
        const itemName = (i.clientName || i.client_name || '').toLowerCase();

        const targetSrId = (activeClientObj.id || '').toLowerCase();
        const targetNumId = (activeClientObj as any).clientIdNum ? String((activeClientObj as any).clientIdNum) : targetSrId.replace(/\D/g, '');
        const targetName = (activeClientObj.name || '').toLowerCase();

        if (targetNumId && itemNumId && itemNumId === targetNumId) return true;
        if (targetSrId && itemSrId && (itemSrId === targetSrId || itemSrId.includes(targetSrId) || targetSrId.includes(itemSrId))) return true;
        if (targetName && itemName && (itemName.includes(targetName) || targetName.includes(itemName))) return true;

        return false;
      });
    }

    if (activeSearch.trim()) {
      const q = activeSearch.toLowerCase().trim();
      list = list.filter(
        (i) =>
          i.clientId.toLowerCase().includes(q) ||
          i.clientName.toLowerCase().includes(q) ||
          (i.project_manager && i.project_manager.toLowerCase().includes(q)) ||
          (i.client_address && i.client_address.toLowerCase().includes(q)) ||
          i.itemName.toLowerCase().includes(q) ||
          (i.upload_url && i.upload_url.toLowerCase().includes(q)) ||
          (i.remark && i.remark.toLowerCase().includes(q))
      );
    }

    if (activeStatus !== 'All') {
      list = list.filter(
        (i) => i.status.toLowerCase() === activeStatus.toLowerCase()
      );
    }

    if (activeIsReceived !== 'All') {
      const targetIsReceived = activeIsReceived === 'Yes';
      list = list.filter((i) => {
        if (targetIsReceived) {
          return i.is_recived === 1 || i.status.toLowerCase() === 'received';
        } else {
          return i.is_recived === 0 || i.status.toLowerCase() !== 'received';
        }
      });
    }

    if (activeFromDate) {
      list = list.filter((i) => {
        const itemDate = i.date || i.created_date || '';
        if (!itemDate) return true;
        return itemDate >= activeFromDate;
      });
    }

    if (activeToDate) {
      list = list.filter((i) => {
        const itemDate = i.date || i.created_date || '';
        if (!itemDate) return true;
        return itemDate <= activeToDate;
      });
    }

    // Apply Step-based workflow filtering matching Web CRM Panels 2-6
    if (activeStepTab === 'step3') {
      list = list.filter((i) => (i.status || '') === 'Approved');
    } else if (activeStepTab === 'step5') {
      list = list.filter((i) => {
        const isStep4Done = (i.status || '') === 'Approved' && Number(i.is_recived) === 1;
        const hasHistory = (i.total_queries ?? (i.queries?.length || 0)) > 0;
        return isStep4Done || hasHistory;
      });
    } else if (activeStepTab === 'step6') {
      list = list.filter((i) => (i.total_queries ?? (i.queries?.length || 0)) > 0);
    }

    return list;
  }, [items, dataMode, selectedClientFilterId, uniqueClients, client, activeSearch, activeStatus, activeIsReceived, activeFromDate, activeToDate, activeStepTab]);

  // Pagination calculation
  const totalItems = filteredItems.length;
  const totalPages = Math.ceil(totalItems / itemsPerPage) || 1;
  const startIndex = (currentPage - 1) * itemsPerPage;
  const endIndex = Math.min(startIndex + itemsPerPage, totalItems);
  const currentPaginatedItems = useMemo(() => {
    return filteredItems.slice(startIndex, endIndex);
  }, [filteredItems, startIndex, endIndex]);

  const handlePageChange = (page: number) => {
    if (page >= 1 && page <= totalPages) {
      setCurrentPage(page);
    }
  };

  const openUrl = (url?: string) => {
    if (!url || url === '#' || url === 'test') {
      alert('No valid document or URL provided for this record.');
      return;
    }
    const targetUrl = url.startsWith('http') ? url : `https://${url}`;
    window.open(targetUrl, '_blank', 'noopener,noreferrer');
  };

  return (
    <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 space-y-4 text-slate-800">
      {/* Header & Data Scope Bar */}
      <div className="bg-slate-50 border border-slate-200 rounded-xl p-3.5 space-y-3">
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-200/80 pb-3">
          <div>
            <div className="flex items-center space-x-2">
              <Truck className="w-5 h-5 text-emerald-600" />
              <h2 className="text-base font-bold text-slate-900">
                Modular Dispatch List
              </h2>
              {onRefresh && (
                <button
                  onClick={handleRefreshClick}
                  disabled={isRefreshing}
                  className="p-1 rounded-md text-slate-500 hover:text-sky-600 hover:bg-slate-200/60 transition-colors cursor-pointer"
                  title="Refresh Dispatch list"
                >
                  <RotateCcw className={`w-3.5 h-3.5 ${isRefreshing ? 'animate-spin text-sky-600' : ''}`} />
                </button>
              )}
            </div>
          </div>

          {/* Segmented Mode Selector */}
          <div className="bg-slate-200/70 p-1 rounded-xl flex items-center space-x-1 shrink-0 self-start sm:self-auto">
            <button
              onClick={() => {
                setDataMode('all');
                setCurrentPage(1);
              }}
              className={`px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center space-x-1.5 cursor-pointer ${
                dataMode === 'all'
                  ? 'bg-slate-900 text-white shadow-xs'
                  : 'text-slate-600 hover:text-slate-900 hover:bg-slate-300/60'
              }`}
            >
              <Globe className="w-3.5 h-3.5 text-sky-400" />
              <span>All Clients</span>
              <span className={`text-[10px] px-1.5 py-0.2 rounded-full font-mono ${dataMode === 'all' ? 'bg-emerald-600 text-white' : 'bg-slate-300 text-slate-700'}`}>
                {items.length}
              </span>
            </button>

            <button
              onClick={() => {
                setDataMode('clientWise');
                setCurrentPage(1);
              }}
              className={`px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center space-x-1.5 cursor-pointer ${
                dataMode === 'clientWise'
                  ? 'bg-emerald-600 text-white shadow-xs'
                  : 'text-slate-600 hover:text-slate-900 hover:bg-slate-300/60'
              }`}
            >
              <User className="w-3.5 h-3.5 text-white" />
              <span>Filter by Client</span>
              <span className={`text-[10px] px-1.5 py-0.2 rounded-full font-mono ${dataMode === 'clientWise' ? 'bg-slate-900 text-white' : 'bg-slate-300 text-slate-700'}`}>
                {uniqueClients.length}
              </span>
            </button>
          </div>
        </div>

        {/* Dynamic Mode Banner */}
        {dataMode === 'clientWise' ? (
          <div className="bg-emerald-50 border border-emerald-200 rounded-xl p-3 space-y-2 text-xs">
            <div className="flex items-center space-x-2.5">
              <div className="w-8 h-8 rounded-lg bg-emerald-600 text-white flex items-center justify-center font-bold text-xs shrink-0 shadow-xs">
                <User className="w-4 h-4" />
              </div>
              <div className="min-w-0 flex-1">
                <span className="text-[10px] text-emerald-700 font-bold uppercase block tracking-wider">Active Client Selection</span>
                {(() => {
                  const selC = selectedClientFilterId ? uniqueClients.find((c) => c.id === selectedClientFilterId) : undefined;
                  return (
                    <>
                      <div className="flex flex-wrap items-center gap-1.5 mt-0.5">
                        <span className="font-bold text-slate-900 text-xs break-words">
                          {selectedClientFilterId ? (selC?.name || 'Selected Client') : 'Select client'}
                        </span>
                        {selectedClientFilterId && (
                          <span className="inline-flex items-center rounded bg-emerald-100 border border-emerald-300 px-1.5 py-0.5 font-mono text-[10px] font-bold text-emerald-800">
                            {selectedClientFilterId}
                          </span>
                        )}
                      </div>
                      {selC && (
                        <div className="mt-1 space-y-0.5 text-[11px] text-slate-700">
                          <div><span className="font-semibold">PM:</span> {selC.projectManager || '-'}</div>
                          <div className="text-slate-600 break-words"><span className="font-semibold">Address:</span> {selC.address || '-'}</div>
                        </div>
                      )}
                    </>
                  );
                })()}
              </div>
            </div>

            <div className="flex flex-col sm:flex-row sm:items-center gap-1.5 pt-2 border-t border-emerald-200/80">
              <span className="text-slate-700 text-xs font-bold shrink-0">Switch Client:</span>
              <select
                value={selectedClientFilterId}
                onChange={(e) => {
                  setSelectedClientFilterId(e.target.value);
                  setCurrentPage(1);
                }}
                className="w-full bg-white border border-emerald-300 font-semibold text-slate-800 text-xs rounded-lg px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 shadow-2xs truncate cursor-pointer"
              >
                <option value="">Select client</option>
                {uniqueClients.map((c) => (
                  <option key={c.id} value={c.id}>
                    {c.name} ({c.id})
                  </option>
                ))}
              </select>
            </div>
          </div>
        ) : (
          <div className="bg-slate-100/80 border border-slate-200/80 rounded-lg p-2 px-3 text-[11px] text-slate-600 flex items-center justify-between">
            <span className="flex items-center space-x-1.5">
              <Globe className="w-3.5 h-3.5 text-sky-600" />
              <span>Viewing combined dispatch records across <strong>all CRM clients</strong>.</span>
            </span>
            <span className="text-[10px] bg-slate-200 text-slate-700 px-2 py-0.5 rounded font-mono font-bold">
              Global View
            </span>
          </div>
        )}
      </div>

      {/* Filter controls bar */}
      <div className="bg-slate-50 rounded-xl border border-slate-200 overflow-hidden text-xs">
        <button
          type="button"
          onClick={() => setIsFilterExpanded(!isFilterExpanded)}
          className="w-full flex items-center justify-between p-3 bg-slate-100/80 hover:bg-slate-200/80 font-bold text-slate-700 transition-colors cursor-pointer select-none"
        >
          <div className="flex items-center space-x-2">
            <Filter className="w-4 h-4 text-sky-600" />
            <span>Filter Options</span>
            {(activeSearch || activeStatus !== 'All' || activeIsReceived !== 'All' || activeFromDate || activeToDate) && (
              <span className="bg-sky-500 text-white text-[10px] px-1.5 py-0.5 rounded-full font-semibold">Active</span>
            )}
          </div>
          <div className="flex items-center space-x-1 text-slate-500 text-[11px]">
            <span>{isFilterExpanded ? 'Hide Filters' : 'Show Filters'}</span>
            <ChevronDown className={`w-4 h-4 transition-transform duration-200 ${isFilterExpanded ? 'rotate-180' : ''}`} />
          </div>
        </button>

        {isFilterExpanded && (
          <div className="grid grid-cols-1 sm:grid-cols-6 gap-2.5 items-end p-3 border-t border-slate-200">
            <div>
              <label className="block text-[11px] font-bold text-slate-600 mb-1">Search Clients</label>
              <input
                type="text"
                placeholder="Search ID, Name or File"
                value={searchQuery}
                onChange={(e) => setSearchQuery(e.target.value)}
                className="w-full bg-white border border-slate-300 rounded-md px-2.5 py-1.5 text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-emerald-500"
              />
            </div>

            <div>
              <label className="block text-[11px] font-bold text-slate-600 mb-1">Status</label>
              <select
                value={statusFilter}
                onChange={(e) => setStatusFilter(e.target.value)}
                className="w-full bg-white border border-slate-300 rounded-md px-2.5 py-1.5 text-slate-800 focus:outline-none focus:ring-1 focus:ring-emerald-500 cursor-pointer"
              >
                <option value="All">All Status</option>
                <option value="Approved">Accepted</option>
                <option value="Pending">Pending</option>
                <option value="Received">Received</option>
              </select>
            </div>

            <div>
              <label className="block text-[11px] font-bold text-slate-600 mb-1">Received?</label>
              <select
                value={isReceivedFilter}
                onChange={(e) => setIsReceivedFilter(e.target.value)}
                className="w-full bg-white border border-slate-300 rounded-md px-2.5 py-1.5 text-slate-800 focus:outline-none focus:ring-1 focus:ring-emerald-500 cursor-pointer"
              >
                <option value="All">All</option>
                <option value="Yes">Yes</option>
                <option value="No">No</option>
              </select>
            </div>

            <div>
              <label className="block text-[11px] font-bold text-slate-600 mb-1">From Date</label>
              <input
                type="date"
                value={fromDate}
                onChange={(e) => setFromDate(e.target.value)}
                className="w-full bg-white border border-slate-300 rounded-md px-2 py-1.5 text-slate-800 focus:outline-none focus:ring-1 focus:ring-emerald-500 cursor-pointer"
              />
            </div>

            <div>
              <label className="block text-[11px] font-bold text-slate-600 mb-1">To Date</label>
              <input
                type="date"
                value={toDate}
                onChange={(e) => setToDate(e.target.value)}
                className="w-full bg-white border border-slate-300 rounded-md px-2 py-1.5 text-slate-800 focus:outline-none focus:ring-1 focus:ring-emerald-500 cursor-pointer"
              />
            </div>

            <div className="flex items-center space-x-1.5">
              <button
                onClick={handleFilter}
                className="flex-1 bg-sky-500 hover:bg-sky-600 text-white font-semibold py-1.5 px-2.5 rounded-md transition-colors cursor-pointer text-center"
              >
                Filter
              </button>
              <button
                onClick={handleReset}
                className="flex-1 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 font-semibold py-1.5 px-2.5 rounded-md transition-colors cursor-pointer text-center"
              >
                Reset
              </button>
            </div>
          </div>
        )}
      </div>

      {/* Step Workflow Tabs (Filtered strictly by Operation Permissions) */}
      {availableTabs.length > 0 ? (
        <div className="flex flex-wrap gap-1.5 bg-slate-100 p-1.5 rounded-xl border border-slate-200">
          {availableTabs.map((tab) => {
            const isActive = activeStepTab === tab.id;
            return (
              <button
                key={tab.id}
                type="button"
                onClick={() => {
                  setActiveStepTab(tab.id);
                  setCurrentPage(1);
                }}
                className={`px-3 py-1.5 rounded-lg text-[11px] font-bold transition-all cursor-pointer ${
                  isActive
                    ? 'bg-slate-900 text-white shadow-xs'
                    : 'bg-white text-slate-700 hover:bg-slate-200/70 border border-slate-200'
                }`}
              >
                {tab.label}
              </button>
            );
          })}
        </div>
      ) : (
        <div className="bg-amber-50 border border-amber-200 rounded-xl p-3 text-xs text-amber-800 flex items-center space-x-2">
          <Lock className="w-4 h-4 shrink-0 text-amber-600" />
          <span>No Dispatch Item workflow permissions are enabled for your role in Operation Permission Matrix.</span>
        </div>
      )}

      {/* Card List View */}
      <div className="space-y-3">
        {availableTabs.length === 0 ? null : currentPaginatedItems.length === 0 ? (
          <div className="bg-slate-50 rounded-xl p-6 text-center text-slate-500 text-xs border border-slate-200 space-y-1">
            {activeStepTab === 'step3' ? (
              <p>No accepted dispatch items waiting for Field Dispatcher Check.</p>
            ) : activeStepTab === 'step5' ? (
              <p>
                Item Query is locked until items are <strong>Accepted</strong>, <strong>Field Dispatched</strong>, and marked <strong>Received</strong> in Step 4.
              </p>
            ) : activeStepTab === 'step6' ? (
              <p>No raised dispatch item queries found to resolve.</p>
            ) : (
              <p className="italic text-slate-400">No dispatch records found.</p>
            )}
          </div>
        ) : (
          <>
          {currentPaginatedItems.length > 1 && (
            <div className="flex items-center justify-between px-1 text-[11px] text-slate-500">
              <span>{currentPaginatedItems.length} items &mdash; tap any card to expand</span>
              {(() => {
                const allOpen = currentPaginatedItems.every((it) => expandedCardIds.has(it.id));
                return (
                  <button
                    type="button"
                    onClick={() =>
                      setExpandedCardIds(allOpen ? new Set() : new Set(currentPaginatedItems.map((it) => it.id)))
                    }
                    className="font-bold text-sky-600 hover:text-sky-800 cursor-pointer"
                  >
                    {allOpen ? 'Collapse All' : 'Expand All'}
                  </button>
                );
              })()}
            </div>
          )}
          {currentPaginatedItems.map((item) => {
            const hasUploadFiles = Array.isArray(item.upload_file) && item.upload_file.length > 0;
            const primaryUploadFile = hasUploadFiles ? item.upload_file![0] : item.imageUrl;
            const statusLower = (item.status || '').toLowerCase();
            const isApproved = (item.status || '') === 'Approved';
            const isRejected = (item.status || '') === 'Reject';
            const isStep2Done = isApproved || isRejected;
            const fieldStatus = item.field_dispatch_status || 'Pending';
            const isFieldChecked = fieldStatus === 'Field Dispatched';
            const isReceivedDone = Number(item.is_recived) === 1;
            const queryList = item.queries || [];
            const queryCount = item.total_queries ?? queryList.length;
            const isCardExpanded = expandedCardIds.has(item.id);
            const isQueriesExpanded =
              expandedQueriesItemIds.has(item.id) ||
              activeStepTab === 'step6' ||
              activeStepTab === 'step5' ||
              activeStepTab === 'overview';
            const canRaiseQueryOnItem = isApproved && isReceivedDone;

            const renderProofStrip = (title: string, mediaList?: BOM3MediaFile[], tone: 'emerald' | 'sky' | 'amber' = 'emerald') => {
              if (!mediaList || mediaList.length === 0) return null;
              const toneClass =
                tone === 'sky'
                  ? 'bg-sky-50/70 border-sky-200 text-sky-900'
                  : tone === 'amber'
                    ? 'bg-amber-50/70 border-amber-200 text-amber-900'
                    : 'bg-emerald-50/70 border-emerald-200 text-emerald-900';
              return (
                <div className={`border rounded-lg p-2 space-y-1.5 ${toneClass}`}>
                  <div className="text-[10px] font-bold uppercase tracking-wider">{title}</div>
                  <div className="flex flex-wrap gap-1.5">
                    {mediaList.map((m, idx) => {
                      const url = m.url || m.path;
                      const kind = m.is_video ? 'video' : m.is_image ? 'image' : getMediaKind(m.fileName || url);
                      return kind === 'image' ? (
                        <button
                          key={idx}
                          type="button"
                          onClick={() => setPreviewMedia({ url, fileName: m.fileName || 'Image', kind: 'image' })}
                          className="w-11 h-11 rounded border border-slate-300 overflow-hidden bg-white cursor-pointer"
                        >
                          <img src={url} alt={m.fileName} className="w-full h-full object-cover" />
                        </button>
                      ) : (
                        <button
                          key={idx}
                          type="button"
                          onClick={() => setPreviewMedia({ url, fileName: m.fileName || 'Video', kind })}
                          className="px-2 py-1 rounded bg-purple-600 text-white text-[10px] font-bold flex items-center space-x-1 cursor-pointer"
                        >
                          <Video className="w-3 h-3" />
                          <span>Video</span>
                        </button>
                      );
                    })}
                  </div>
                </div>
              );
            };

            return (
              <div
                key={item.id}
                className="bg-slate-50 rounded-xl border border-slate-200 hover:border-sky-300 transition-all text-xs text-slate-800 shadow-2xs overflow-hidden"
              >
                {/* Accordion Trigger Header: Client info, Status, Query Count & Chevron */}
                <button
                  type="button"
                  aria-expanded={isCardExpanded}
                  onClick={() => toggleCardExpand(item.id)}
                  className="w-full p-3.5 text-left flex items-center justify-between gap-2.5 hover:bg-white/70 transition-colors cursor-pointer"
                >
                  <div className="flex items-center space-x-2.5 min-w-0 flex-1">
                    <div className="w-10 h-10 rounded-lg overflow-hidden border border-slate-300 shrink-0 bg-white shadow-2xs flex items-center justify-center">
                      {primaryUploadFile ? (
                        getMediaKind(primaryUploadFile) === 'video' ? (
                          <div className="w-full h-full flex items-center justify-center bg-purple-100 text-purple-700">
                            <Video className="w-4 h-4" />
                          </div>
                        ) : getMediaKind(primaryUploadFile) === 'pdf' ? (
                          <div className="w-full h-full flex items-center justify-center bg-sky-50 text-sky-600">
                            <FileText className="w-4 h-4" />
                          </div>
                        ) : (
                          <img
                            src={primaryUploadFile}
                            alt={item.itemName}
                            className="w-full h-full object-cover"
                            onError={(e) => {
                              (e.target as HTMLElement).style.display = 'none';
                            }}
                          />
                        )
                      ) : (
                        <ImageIcon className="w-4 h-4 text-slate-400" />
                      )}
                    </div>
                    <div className="min-w-0 flex-1">
                      <div className="flex flex-wrap items-center gap-1.5">
                        {(Boolean(item.parent_query_id) || item.modular_type === 'Re-Dispatch') && (
                          <span className="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase bg-purple-600 text-white">
                            Re-Dispatch {item.parent_query_code || ''}
                          </span>
                        )}
                        <span className="font-bold text-slate-900 text-xs break-words">{item.itemName}</span>
                        {item.modular_type && item.modular_type !== 'Re-Dispatch' && (
                          <span
                            className={`inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase border ${
                              item.modular_type === 'Full'
                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                : 'bg-sky-50 text-sky-700 border-sky-200'
                            }`}
                          >
                            {item.modular_type}
                          </span>
                        )}
                      </div>
                      <div className="mt-0.5 flex flex-wrap items-center gap-1.5 text-[11px]">
                        <span className="font-bold text-sky-700 truncate">{item.clientName}</span>
                        <span className="inline-flex items-center rounded bg-sky-50 border border-sky-200 px-1.5 py-0.5 font-mono text-[10px] font-bold text-sky-700 shrink-0">
                          {item.clientId && item.clientId !== 'N/A' ? item.clientId : (item.client_id ? `HC${item.client_id}` : '-')}
                        </span>
                        {queryCount > 0 && (
                          <span className="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-bold text-rose-700">
                            {queryCount} {queryCount === 1 ? 'Query' : 'Queries'}
                          </span>
                        )}
                      </div>
                    </div>
                  </div>

                  <div className="flex items-center gap-2 shrink-0">
                    <div className="flex flex-col items-end space-y-1">
                      <span
                        className={`px-2 py-0.5 rounded-md text-white text-[10px] font-extrabold uppercase shadow-xs flex items-center space-x-1 ${
                          statusLower === 'approved'
                            ? 'bg-emerald-600'
                            : statusLower === 'reject'
                              ? 'bg-red-600'
                              : 'bg-amber-500'
                        }`}
                      >
                        {statusLower === 'approved' ? (
                          <CheckCircle2 className="w-3 h-3" />
                        ) : statusLower === 'reject' ? (
                          <XCircle className="w-3 h-3" />
                        ) : (
                          <Clock className="w-3 h-3" />
                        )}
                        <span>
                          {statusLower === 'approved'
                            ? 'Accepted'
                            : statusLower === 'reject'
                              ? 'Rejected'
                              : item.status || 'Pending'}
                        </span>
                      </span>
                      <span
                        className={`px-1.5 py-0.5 rounded text-[9px] font-bold border ${
                          isReceivedDone
                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                            : isFieldChecked
                              ? 'bg-sky-50 text-sky-700 border-sky-200'
                              : 'bg-slate-100 text-slate-600 border-slate-200'
                        }`}
                      >
                        {isReceivedDone ? 'Received' : isFieldChecked ? 'Field Dispatched' : 'Not Received'}
                      </span>
                    </div>
                    <ChevronDown
                      className={`w-4 h-4 text-slate-400 transition-transform duration-200 ${
                        isCardExpanded ? 'rotate-180 text-slate-700' : ''
                      }`}
                    />
                  </div>
                </button>

                {isCardExpanded && (
                  <div className="px-4 pb-4 pt-3 border-t border-slate-200/80 space-y-3 bg-white/50">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                      <div className="space-y-0.5 text-[11px]">
                        <p className="text-slate-700 flex items-start gap-1">
                          <User className="w-3 h-3 text-sky-600 shrink-0 mt-0.5" />
                          <span>
                            <span className="font-semibold">PM:</span> {item.project_manager || '-'}
                          </span>
                        </p>
                        <p className="text-slate-500 flex items-start gap-1">
                          <MapPin className="w-3 h-3 text-rose-500 shrink-0 mt-0.5" />
                          <span className="break-words">
                            <span className="font-semibold text-slate-600">Address:</span> {item.client_address || '-'}
                          </span>
                        </p>
                      </div>

                      {queryCount > 0 && (effectivePerms.step5_query || effectivePerms.step6_resolve_query) && (
                        <button
                          type="button"
                          onClick={() => toggleQueries(item.id)}
                          className="text-[11px] font-bold text-rose-600 hover:text-rose-700 bg-rose-50 border border-rose-200 px-2 py-0.5 rounded-full flex items-center space-x-1 transition-colors cursor-pointer"
                        >
                          <MessageSquare className="w-3 h-3" />
                          <span>{queryCount} {queryCount === 1 ? 'Query' : 'Queries'}</span>
                          {isQueriesExpanded ? <ChevronUp className="w-3 h-3" /> : <ChevronDown className="w-3 h-3" />}
                        </button>
                      )}
                    </div>

                {/* Details Grid */}
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs pt-2.5 border-t border-slate-200/80">
                  <div>
                    <span className="text-slate-400 block text-[10px] font-semibold">Created Date</span>
                    <span className="font-medium text-slate-700">
                      {item.created_date || item.date || 'N/A'}
                    </span>
                  </div>

                  <div>
                    <span className="text-slate-400 block text-[10px] font-semibold">Accepted Date</span>
                    <span className="font-medium text-slate-700">
                      {item.status_approve_date || 'N/A'}
                    </span>
                  </div>

                  <div>
                    <span className="text-slate-400 block text-[10px] font-semibold">Dispatch ID</span>
                    <span className="font-mono font-bold text-slate-800">
                      #{item.id}
                    </span>
                  </div>
                </div>

                {statusLower === 'reject' && item.remark && (
                  <div className="bg-red-50 border border-red-200 rounded-lg p-2 text-[11px] text-red-700">
                    <strong>Rejection Remark:</strong> {item.remark}
                  </div>
                )}

                {renderProofStrip('Step 2: Acceptance Proof', item.approve_media, 'emerald')}

                {(isFieldChecked || (item.field_dispatch_media && item.field_dispatch_media.length > 0) || item.field_dispatch_remark) && (
                  <div className="space-y-1.5">
                    {renderProofStrip('Step 3: Field Check Proof', item.field_dispatch_media, 'sky')}
                    {(item.field_dispatch_remark || item.field_dispatch_by_name) && (
                      <div className="bg-sky-50/70 border border-sky-200 rounded-lg p-2 text-[11px] text-slate-700 space-y-0.5">
                        {item.field_dispatch_remark && (
                          <div><strong>Field Remark:</strong> {item.field_dispatch_remark}</div>
                        )}
                        {(item.field_dispatch_by_name || item.field_dispatch_at) && (
                          <div className="text-[10px] text-slate-500">
                            Checked by: {item.field_dispatch_by_name || 'User'}
                            {item.field_dispatch_at ? ` (${item.field_dispatch_at})` : ''}
                          </div>
                        )}
                      </div>
                    )}
                  </div>
                )}

                {renderProofStrip('Step 4: Item Received Proof', item.received_media, 'amber')}

                {/* Queries Thread (Collapsible Accordion) */}
                {isQueriesExpanded && queryList.length > 0 && (
                  <div className="bg-rose-50/70 border border-rose-200 rounded-xl p-3 space-y-2.5 animate-in fade-in duration-200">
                    <div className="flex items-center justify-between border-b border-rose-200/80 pb-1.5">
                      <span className="text-xs font-bold text-rose-900 flex items-center space-x-1.5">
                        <MessageSquare className="w-3.5 h-3.5 text-rose-600" />
                        <span>Dispatch Queries Thread ({queryList.length})</span>
                      </span>
                      {effectivePerms.step5_query && canRaiseQueryOnItem && (
                        <button
                          type="button"
                          onClick={() => openAddQueryModal(item)}
                          className="text-[10px] font-bold text-rose-700 hover:text-rose-900 bg-white border border-rose-300 px-2 py-0.5 rounded transition-colors cursor-pointer flex items-center space-x-1"
                        >
                          <Plus className="w-3 h-3" />
                          <span>Add Query</span>
                        </button>
                      )}
                    </div>

                    <div className="space-y-2 max-h-72 overflow-y-auto pr-1 text-xs">
                      {queryList.map((q) => {
                        const mediaKind = getMediaKind(q.file_name || q.file_url);
                        const boxLabel =
                          q.query_type === 'Validation Error / Additional Requirement'
                            ? 'Box No or Area'
                            : 'Box No';
                        const qCode = q.query_code || `MOD-QRY-${String(q.id).padStart(5, '0')}`;
                        const qStatus = q.status || 'Pending';
                        const isQueryResolved = qStatus === 'Resolved';
                        const isRdReq = qStatus === 'Re-Dispatch Required';
                        const isRdRec = qStatus === 'Re-Dispatch Received';
                        const rdInfo = q.linked_redispatch || null;
                        const rdInProgress = Boolean(rdInfo && rdInfo.status !== 'Reject' && Number(rdInfo.is_recived) !== 1);
                        const canUploadRd = effectivePerms.step1_photos && isRdReq && !rdInProgress;
                        const canAddComment = !isQueryResolved && (Boolean(effectivePerms.step5_query) || Boolean(effectivePerms.step6_resolve_query));
                        const canShowResolveBtn =
                          !isQueryResolved &&
                          Boolean(effectivePerms.step6_resolve_query);

                        return (
                          <div
                            key={q.id}
                            className={`bg-white p-2.5 rounded-lg border shadow-2xs space-y-1.5 ${
                              isQueryResolved ? 'border-emerald-300' : isRdReq ? 'border-purple-300' : isRdRec ? 'border-sky-300' : 'border-rose-200'
                            }`}
                          >
                            <div className="flex items-center justify-between gap-2 text-[10px]">
                              <div className="flex items-center gap-1.5 flex-wrap">
                                <span className="px-1.5 py-0.5 rounded bg-slate-900 text-white font-mono text-[9px] font-bold">
                                  {qCode}
                                </span>
                                <span className="font-bold text-slate-800 flex items-center space-x-1">
                                  <User className="w-3 h-3 text-rose-500" />
                                  <span>{q.uploaded_by_name || 'Staff User'}</span>
                                </span>
                              </div>
                              <div className="flex items-center space-x-1.5">
                                <span
                                  className={`px-1.5 py-0.5 rounded font-bold text-[9px] uppercase ${
                                    isQueryResolved
                                      ? 'bg-emerald-100 text-emerald-800 border border-emerald-200'
                                      : isRdRec
                                        ? 'bg-sky-100 text-sky-800 border border-sky-200'
                                        : isRdReq
                                          ? 'bg-purple-100 text-purple-800 border border-purple-200'
                                          : 'bg-amber-100 text-amber-800 border border-amber-200'
                                  }`}
                                >
                                  {isQueryResolved ? 'Final Resolved' : qStatus}
                                </span>
                                <span className="text-slate-400 font-mono">
                                  {q.created_date || ''}
                                </span>
                              </div>
                            </div>

                            {q.query_type && (
                              <div>
                                <span className="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                  {q.query_type}
                                </span>
                              </div>
                            )}

                            {(q.box_no || q.received_size || q.required_size || q.reason_of_requirement) && (
                              <div className="grid grid-cols-1 sm:grid-cols-2 gap-1.5 bg-slate-50 border border-slate-200 rounded-md p-2 text-[11px]">
                                {q.box_no && (
                                  <div>
                                    <span className="text-slate-500 font-semibold">{boxLabel}: </span>
                                    <span className="text-slate-800 font-bold">{q.box_no}</span>
                                  </div>
                                )}
                                {q.received_size && (
                                  <div>
                                    <span className="text-slate-500 font-semibold">Received Size: </span>
                                    <span className="text-slate-800 font-bold">{q.received_size}</span>
                                  </div>
                                )}
                                {q.required_size && (
                                  <div>
                                    <span className="text-slate-500 font-semibold">Required Size: </span>
                                    <span className="text-slate-800 font-bold">{q.required_size}</span>
                                  </div>
                                )}
                                {q.reason_of_requirement && (
                                  <div className="sm:col-span-2">
                                    <span className="text-slate-500 font-semibold">Reason of Requirement: </span>
                                    <span className="text-slate-800">{q.reason_of_requirement}</span>
                                  </div>
                                )}
                              </div>
                            )}

                            <p className="text-slate-700 text-xs font-medium pl-0.5 leading-relaxed">
                              {q.remarks}
                            </p>

                            {q.file_url && (
                              <div className="pt-0.5 flex flex-wrap items-center gap-1.5">
                                {mediaKind === 'video' ? (
                                  <button
                                    type="button"
                                    onClick={() =>
                                      setPreviewMedia({
                                        url: q.file_url!,
                                        fileName: q.file_name || 'Video Attachment',
                                        kind: 'video',
                                      })
                                    }
                                    className="text-[10px] font-bold text-purple-700 hover:bg-purple-100 flex items-center space-x-1 bg-purple-50 px-2.5 py-1 rounded border border-purple-200 cursor-pointer"
                                  >
                                    <Video className="w-3 h-3 text-purple-600" />
                                    <span>Play Video</span>
                                  </button>
                                ) : mediaKind === 'image' ? (
                                  <button
                                    type="button"
                                    onClick={() =>
                                      setPreviewMedia({
                                        url: q.file_url!,
                                        fileName: q.file_name || 'Image Attachment',
                                        kind: 'image',
                                      })
                                    }
                                    className="text-[10px] font-bold text-sky-700 hover:bg-sky-100 flex items-center space-x-1 bg-sky-50 px-2.5 py-1 rounded border border-sky-200 cursor-pointer"
                                  >
                                    <Eye className="w-3 h-3 text-sky-600" />
                                    <span>View Image</span>
                                  </button>
                                ) : null}

                                <button
                                  type="button"
                                  onClick={() => openUrl(q.file_url)}
                                  className="text-[10px] font-bold text-slate-600 hover:underline flex items-center space-x-1 bg-slate-50 px-2 py-1 rounded border border-slate-200 cursor-pointer"
                                >
                                  <Paperclip className="w-3 h-3 text-slate-500" />
                                  <span className="truncate max-w-[180px]">{q.file_name || 'Attached File'}</span>
                                  <ExternalLink className="w-3 h-3 shrink-0" />
                                </button>
                              </div>
                            )}

                            {(isRdReq || isRdRec || rdInfo) && (
                              <div className="bg-purple-50 border border-purple-200 rounded-md px-2 py-1.5 text-[10.5px] text-purple-900 flex flex-wrap items-center justify-between gap-1.5">
                                <span>
                                  <strong>Re-Dispatch:</strong>{' '}
                                  {rdInfo
                                    ? `${rdInfo.file_name} (${
                                        rdInfo.status === 'Reject'
                                          ? 'Rejected — Re-upload Needed'
                                          : rdInfo.is_recived === 1
                                            ? 'Step 4 Received — Ready for Final Resolve'
                                            : rdInfo.field_dispatch_status === 'Field Dispatched'
                                              ? 'Step 3 Field Dispatched'
                                              : rdInfo.status === 'Approved'
                                                ? 'Step 2 Accepted'
                                                : 'Step 1 Uploaded'
                                      })`
                                    : 'Awaiting Step 1 Re-Dispatch Photo Upload'}
                                </span>
                              </div>
                            )}

                            {q.comments && q.comments.length > 0 && (
                              <div className="bg-slate-50 border border-slate-200 rounded-md p-2 space-y-1.5">
                                <div className="text-[10px] font-bold text-slate-600 uppercase">
                                  Comments &amp; History ({q.comments.length})
                                </div>
                                {q.comments.map((cm) => (
                                  <div key={cm.id} className="bg-white border border-slate-200 rounded p-1.5 text-[10.5px] space-y-0.5">
                                    <div className="flex items-center justify-between gap-1">
                                      <span className="font-bold text-slate-800">
                                        <span className="inline-block mr-1 px-1 py-0.2 rounded bg-slate-100 text-slate-700 text-[9px]">{cm.action_type || 'Comment'}</span>
                                        {cm.comment_by_name || 'User'}
                                      </span>
                                      <span className="text-[9px] text-slate-400 font-mono">{cm.created_at || ''}</span>
                                    </div>
                                    <p className="text-slate-700 leading-snug">{cm.comment_text}</p>
                                  </div>
                                ))}
                              </div>
                            )}

                            {isQueryResolved && (
                              <div className="bg-emerald-50 border border-emerald-200 rounded-md p-2 space-y-1 text-[11px] text-emerald-900">
                                <div className="font-bold flex items-center space-x-1">
                                  <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
                                  <span>Final Resolution: {q.resolve_remarks || 'Marked Resolved'}</span>
                                </div>
                                <div className="text-[10px] text-emerald-700">
                                  Resolved by: {q.resolved_by_name || 'Staff'}
                                  {q.resolved_at ? ` (${q.resolved_at})` : ''}
                                </div>
                                {q.resolve_media && q.resolve_media.length > 0 && (
                                  <div className="flex flex-wrap gap-1.5 pt-1">
                                    {q.resolve_media.map((rm, rIdx) => {
                                      const rUrl = rm.url || rm.path;
                                      const rKind = rm.is_video
                                        ? 'video'
                                        : rm.is_image
                                          ? 'image'
                                          : getMediaKind(rm.fileName || rUrl);
                                      return rKind === 'image' ? (
                                        <button
                                          key={rIdx}
                                          type="button"
                                          onClick={() => setPreviewMedia({ url: rUrl, fileName: rm.fileName || 'Proof', kind: 'image' })}
                                          className="w-10 h-10 rounded border border-emerald-300 overflow-hidden bg-white cursor-pointer"
                                        >
                                          <img src={rUrl} alt={rm.fileName} className="w-full h-full object-cover" />
                                        </button>
                                      ) : rKind === 'video' ? (
                                        <button
                                          key={rIdx}
                                          type="button"
                                          onClick={() => setPreviewMedia({ url: rUrl, fileName: rm.fileName || 'Video', kind: 'video' })}
                                          className="px-2 py-0.5 rounded bg-purple-600 text-white text-[10px] font-bold flex items-center space-x-1 cursor-pointer"
                                        >
                                          <Video className="w-3 h-3" />
                                          <span>Video</span>
                                        </button>
                                      ) : (
                                        <button
                                          key={rIdx}
                                          type="button"
                                          onClick={() => openUrl(rUrl)}
                                          className="px-2 py-0.5 rounded bg-sky-600 text-white text-[10px] font-bold flex items-center space-x-1 cursor-pointer"
                                        >
                                          <FileText className="w-3 h-3" />
                                          <span className="truncate max-w-[120px]">{rm.fileName || 'File'}</span>
                                        </button>
                                      );
                                    })}
                                  </div>
                                )}
                              </div>
                            )}

                            {(canAddComment || canUploadRd || canShowResolveBtn) && (
                              <div className="pt-1 flex flex-wrap justify-end gap-1.5">
                                {canAddComment && (
                                  <button
                                    type="button"
                                    onClick={() => openCommentQueryModal(item, q)}
                                    className="px-2.5 py-1 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 font-bold rounded text-[11px] flex items-center space-x-1 cursor-pointer"
                                  >
                                    <MessageSquare className="w-3 h-3" />
                                    <span>Add Comment</span>
                                  </button>
                                )}
                                {canUploadRd && (
                                  <button
                                    type="button"
                                    onClick={() => openRedispatchUploadModal(item, q)}
                                    className="px-2.5 py-1 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded text-[11px] flex items-center space-x-1 shadow-2xs cursor-pointer"
                                  >
                                    <Upload className="w-3 h-3" />
                                    <span>Upload Re-Dispatch</span>
                                  </button>
                                )}
                                {canShowResolveBtn && (
                                  <button
                                    type="button"
                                    onClick={() => openResolveQueryModal(item, q)}
                                    className="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded text-[11px] flex items-center space-x-1 shadow-2xs cursor-pointer"
                                  >
                                    <CheckCircle2 className="w-3 h-3" />
                                    <span>{isRdRec ? 'Final Resolve' : 'Resolve / Re-Dispatch'}</span>
                                  </button>
                                )}
                              </div>
                            )}
                          </div>
                        );
                      })}
                    </div>
                  </div>
                )}

                {/* Action Bar */}
                <div className="pt-2 border-t border-slate-200/80 flex flex-wrap items-center justify-between gap-2">
                  <div className="flex flex-wrap items-center gap-1.5">
                    {hasUploadFiles ? (
                      item.upload_file!.map((fUrl, idx) => {
                        const docKind = getMediaKind(fUrl);
                        if (docKind === 'video' || docKind === 'image') {
                          return (
                            <button
                              key={idx}
                              type="button"
                              onClick={() =>
                                setPreviewMedia({
                                  url: fUrl,
                                  fileName: `${item.itemName || 'Dispatch'} #${idx + 1}`,
                                  kind: docKind,
                                })
                              }
                              className={`px-3 py-1.5 text-white font-bold rounded-lg text-xs flex items-center space-x-1.5 shadow-xs transition-colors cursor-pointer ${
                                docKind === 'video'
                                  ? 'bg-purple-600 hover:bg-purple-700'
                                  : 'bg-sky-600 hover:bg-sky-700'
                              }`}
                            >
                              {docKind === 'video' ? (
                                <Video className="w-3.5 h-3.5" />
                              ) : (
                                <ImageIcon className="w-3.5 h-3.5" />
                              )}
                              <span>{docKind === 'video' ? `Video #${idx + 1}` : `Photo #${idx + 1}`}</span>
                            </button>
                          );
                        }
                        return (
                          <button
                            key={idx}
                            type="button"
                            onClick={() => openUrl(fUrl)}
                            className="px-3 py-1.5 bg-sky-600 hover:bg-sky-700 text-white font-bold rounded-lg text-xs flex items-center space-x-1.5 shadow-xs transition-colors cursor-pointer"
                          >
                            <FileText className="w-3.5 h-3.5" />
                            <span>View Doc #{idx + 1}</span>
                            <ExternalLink className="w-3 h-3 opacity-80" />
                          </button>
                        );
                      })
                    ) : item.imageUrl && item.imageUrl !== '#' ? (
                      (() => {
                        const singleKind = getMediaKind(item.imageUrl);
                        if (singleKind === 'video' || singleKind === 'image') {
                          return (
                            <button
                              type="button"
                              onClick={() =>
                                setPreviewMedia({
                                  url: item.imageUrl!,
                                  fileName: item.itemName || 'Attachment',
                                  kind: singleKind,
                                })
                              }
                              className={`px-3 py-1.5 text-white font-bold rounded-lg text-xs flex items-center space-x-1.5 shadow-xs transition-colors cursor-pointer ${
                                singleKind === 'video'
                                  ? 'bg-purple-600 hover:bg-purple-700'
                                  : 'bg-sky-600 hover:bg-sky-700'
                              }`}
                            >
                              {singleKind === 'video' ? (
                                <Video className="w-3.5 h-3.5" />
                              ) : (
                                <ImageIcon className="w-3.5 h-3.5" />
                              )}
                              <span>{singleKind === 'video' ? 'View Video' : 'View Photo'}</span>
                            </button>
                          );
                        }
                        return (
                          <button
                            type="button"
                            onClick={() => openUrl(item.imageUrl)}
                            className="px-3 py-1.5 bg-sky-600 hover:bg-sky-700 text-white font-bold rounded-lg text-xs flex items-center space-x-1.5 shadow-xs transition-colors cursor-pointer"
                          >
                            <FileText className="w-3.5 h-3.5" />
                            <span>View Attachment</span>
                            <ExternalLink className="w-3 h-3 opacity-80" />
                          </button>
                        );
                      })()
                    ) : (
                      <span className="text-[11px] text-slate-400 italic">No File Attached</span>
                    )}
                  </div>

                  <div className="flex flex-wrap items-center gap-1.5">
                    {/* Step 2: Accept / Reject Button (shown inside expanded card whenever actionable, or always on Step 2 / Overview) */}
                    {effectivePerms.step2_approve && (!isStep2Done || activeStepTab === 'step2' || activeStepTab === 'overview') && (
                      <button
                        type="button"
                        disabled={isStep2Done}
                        onClick={() => openApproveModal(item)}
                        className={`px-2.5 py-1.5 disabled:opacity-60 disabled:cursor-not-allowed text-white font-bold rounded-lg text-xs flex items-center space-x-1 cursor-pointer shadow-xs transition-colors ${
                          isRejected ? 'bg-red-600 hover:bg-red-700' : 'bg-emerald-600 hover:bg-emerald-700'
                        }`}
                      >
                        <ShieldCheck className="w-3.5 h-3.5" />
                        <span>{isApproved ? 'Accepted' : isRejected ? 'Rejected' : 'Accept / Reject'}</span>
                      </button>
                    )}

                    {/* Step 3: Field Dispatcher Check Button (shown inside expanded card whenever actionable, or always on Step 3 / Overview) */}
                    {effectivePerms.step3_field_check && ((isApproved && !isFieldChecked) || activeStepTab === 'step3' || activeStepTab === 'overview') && (
                      isApproved ? (
                        isFieldChecked ? (
                          <span className="px-2.5 py-1.5 bg-sky-50 text-sky-700 border border-sky-200 rounded-lg text-[11px] font-bold flex items-center space-x-1">
                            <CheckCircle2 className="w-3.5 h-3.5" />
                            <span>Field Dispatched</span>
                          </span>
                        ) : (
                          <button
                            type="button"
                            onClick={() => openFieldCheckModal(item)}
                            className="px-2.5 py-1.5 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-lg text-xs flex items-center space-x-1 cursor-pointer shadow-xs transition-colors"
                          >
                            <Camera className="w-3.5 h-3.5" />
                            <span>Field Check</span>
                          </button>
                        )
                      ) : (
                        <span className="px-2 py-1 bg-amber-50 text-amber-700 border border-amber-200 rounded text-[10px] font-semibold">
                          Waiting Acceptance
                        </span>
                      )
                    )}

                    {/* Step 4: Dispatch Status Button (shown inside expanded card whenever actionable, or always on Step 4 / Overview) */}
                    {effectivePerms.step4_status && ((isApproved && isFieldChecked && !isReceivedDone) || activeStepTab === 'step4' || activeStepTab === 'overview') && (
                      isApproved && isFieldChecked ? (
                        isReceivedDone ? (
                          <button
                            type="button"
                            disabled
                            className="px-2.5 py-1.5 bg-emerald-600 opacity-75 cursor-not-allowed text-white font-bold rounded-lg text-xs flex items-center space-x-1 shadow-xs"
                            title="Locked: Item already marked Received"
                          >
                            <CheckCircle2 className="w-3.5 h-3.5" />
                            <span>Received</span>
                          </button>
                        ) : (
                          <button
                            type="button"
                            onClick={() => openStatusModal(item)}
                            className="px-2.5 py-1.5 bg-amber-500 hover:bg-amber-600 text-white font-bold rounded-lg text-xs flex items-center space-x-1 cursor-pointer shadow-xs transition-colors"
                            title="Dispatch Status (Item Received)"
                          >
                            <Check className="w-3.5 h-3.5 stroke-[3]" />
                            <span>Dispatch Status</span>
                          </button>
                        )
                      ) : (
                        <span className="px-2 py-1 bg-slate-100 text-slate-600 border border-slate-200 rounded text-[10px] font-semibold flex items-center space-x-1">
                          <Lock className="w-3 h-3" />
                          <span>{!isApproved ? 'Waiting Acceptance' : 'Pending Field Check'}</span>
                        </span>
                      )
                    )}

                    {/* Step 5: Add Query Button (always shown inside expanded card when permitted & ready, plus status chip on Step 5 / Overview) */}
                    {effectivePerms.step5_query && (canRaiseQueryOnItem || activeStepTab === 'step5' || activeStepTab === 'overview') && (
                      canRaiseQueryOnItem ? (
                        <button
                          type="button"
                          onClick={() => openAddQueryModal(item)}
                          className="px-3 py-1.5 bg-rose-500 hover:bg-rose-600 text-white font-bold rounded-lg text-xs flex items-center space-x-1.5 cursor-pointer shadow-xs transition-colors"
                          title="Add Query to Dispatch"
                        >
                          <MessageSquare className="w-3.5 h-3.5" />
                          <span>Add Query</span>
                        </button>
                      ) : (
                        <span className="px-2 py-1 bg-slate-100 text-slate-500 border border-slate-200 rounded text-[10px] font-semibold flex items-center space-x-1">
                          <Lock className="w-3 h-3" />
                          <span>Needs Step 4 Received</span>
                        </span>
                      )
                    )}
                  </div>
                </div>
                  </div>
                )}
              </div>
            );
          })}
          </>
        )}
      </div>

      {/* Pagination Footer */}
      {totalPages > 1 && (
        <div className="flex flex-col sm:flex-row items-center justify-between gap-3 pt-3 border-t border-slate-200 text-xs">
          <div className="text-slate-500 text-[11px]">
            Showing <span className="font-semibold text-slate-800">{startIndex + 1}</span> to{' '}
            <span className="font-semibold text-slate-800">{endIndex}</span> of{' '}
            <span className="font-semibold text-slate-800">{totalItems}</span> records
          </div>

          <div className="flex items-center space-x-1">
            <button
              onClick={() => handlePageChange(1)}
              disabled={currentPage === 1}
              className="p-1.5 rounded-md border border-slate-300 text-slate-600 hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
              title="First Page"
            >
              <ChevronsLeft className="w-4 h-4" />
            </button>
            <button
              onClick={() => handlePageChange(currentPage - 1)}
              disabled={currentPage === 1}
              className="p-1.5 rounded-md border border-slate-300 text-slate-600 hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
              title="Previous Page"
            >
              <ChevronLeft className="w-4 h-4" />
            </button>

            <span className="px-3 py-1 font-bold text-slate-800 text-xs">
              Page {currentPage} of {totalPages}
            </span>

            <button
              onClick={() => handlePageChange(currentPage + 1)}
              disabled={currentPage === totalPages}
              className="p-1.5 rounded-md border border-slate-300 text-slate-600 hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
              title="Next Page"
            >
              <ChevronRight className="w-4 h-4" />
            </button>
            <button
              onClick={() => handlePageChange(totalPages)}
              disabled={currentPage === totalPages}
              className="p-1.5 rounded-md border border-slate-300 text-slate-600 hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
              title="Last Page"
            >
              <ChevronsRight className="w-4 h-4" />
            </button>
          </div>
        </div>
      )}

      {/* Remarks Section */}
      <div className="bg-sky-50 rounded-2xl p-4 border border-sky-200 space-y-3">
        <h3 className="text-xs font-bold text-sky-900 border-b border-sky-200 pb-1.5">Remarks</h3>

        <div className="space-y-1.5">
          {remarksList.length > 0 ? (
            remarksList.map((r, i) => (
              <div key={i} className="p-2 bg-white rounded-lg text-xs text-slate-700 border border-sky-100 font-medium leading-relaxed">
                • {r}
              </div>
            ))
          ) : (
            <div className="p-2 bg-white/70 rounded-lg text-xs text-slate-500 italic border border-sky-100/60 font-medium">
              No Remarks
            </div>
          )}
        </div>

        <div className="space-y-2 pt-1">
          <textarea
            rows={2}
            value={remarkInput}
            onChange={(e) => setRemarkInput(e.target.value)}
            placeholder="Enter remark..."
            className="w-full p-2.5 bg-white border border-sky-300 rounded-lg text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-sky-500"
          ></textarea>

          <button
            onClick={handleAddRemark}
            className="px-4 py-1.5 bg-sky-500 hover:bg-sky-600 text-white font-bold text-xs rounded transition-colors cursor-pointer shadow-sm"
          >
            Add Remark
          </button>
        </div>
      </div>

      {/* ================= MODAL 1: ADD DISPATCH QUERY (Red Header, Native Dialog) ================= */}
      <dialog
        ref={queryDialogRef}
        aria-labelledby="add-dispatch-query-title"
        {...({ closedby: 'closerequest' } as any)}
        onCancel={(e) => {
          e.preventDefault();
          requestCloseAddQueryModal();
        }}
        onClick={(e) => {
          const dialog = queryDialogRef.current;
          if (!dialog || e.target !== dialog) return;
          const rect = dialog.getBoundingClientRect();
          const inside =
            rect.top <= e.clientY &&
            e.clientY <= rect.top + rect.height &&
            rect.left <= e.clientX &&
            e.clientX <= rect.left + rect.width;
          if (!inside) {
            requestCloseAddQueryModal();
          }
        }}
        className="m-auto p-0 rounded-xl max-w-lg w-[calc(100%-1.5rem)] overflow-hidden shadow-2xl border border-slate-200 bg-white"
      >
        {queryModalItem && (
          <form onSubmit={handleQuerySubmit} noValidate className="max-h-[90dvh] flex flex-col">
            {/* Red Title Banner */}
            <div className="bg-red-500 px-4 py-3 text-white flex items-center justify-between shrink-0">
              <div className="flex items-center space-x-2">
                <MessageSquare className="w-4 h-4" />
                <h1 id="add-dispatch-query-title" className="text-sm font-bold tracking-wide">
                  Add Item Queries (Batch)
                </h1>
              </div>
              <button
                type="button"
                disabled={isSubmittingQuery}
                onClick={requestCloseAddQueryModal}
                aria-label="Close Add Item Query modal"
                className="text-white/90 hover:text-white cursor-pointer rounded-md p-1 hover:bg-white/10"
              >
                <X className="w-4 h-4" />
              </button>
            </div>

            {dqShowCloseConfirm && (
              <div
                role="alertdialog"
                aria-labelledby="dq-close-confirm-title"
                className="border-b-2 border-orange-400 bg-orange-50 px-4 py-3 text-xs shrink-0 space-y-2"
              >
                <div className="flex items-start gap-2 text-orange-900">
                  <AlertTriangle className="w-4 h-4 shrink-0 mt-0.5 text-orange-600" />
                  <div>
                    <div id="dq-close-confirm-title" className="font-bold">
                      Are you sure you want to discard and close?
                    </div>
                    <p className="mt-0.5 text-[11px] text-orange-800">
                      You have{' '}
                      {[
                        dqSavedQueries.length > 0
                          ? `${dqSavedQueries.length} saved quer${dqSavedQueries.length === 1 ? 'y' : 'ies'} not submitted yet`
                          : '',
                        hasUnsavedDqDraft() ? 'an unsaved query draft in the editor' : '',
                      ]
                        .filter(Boolean)
                        .join(' and ')}
                      . Closing now will lose all unsaved and unsubmitted data.
                    </p>
                  </div>
                </div>
                <div className="flex justify-end gap-2">
                  <button
                    ref={dqKeepEditingBtnRef}
                    type="button"
                    onClick={() => setDqShowCloseConfirm(false)}
                    className="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-[11px] font-bold text-slate-700 hover:bg-slate-50 cursor-pointer"
                  >
                    Keep Editing
                  </button>
                  <button
                    type="button"
                    onClick={forceCloseAddQueryModal}
                    className="rounded-lg bg-red-600 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-red-700 cursor-pointer"
                  >
                    Yes, Discard &amp; Close
                  </button>
                </div>
              </div>
            )}

            <div className="p-4 space-y-3 text-xs overflow-y-auto flex-1">
              <div className="bg-slate-50 p-2.5 rounded-lg border border-slate-200 flex items-center justify-between gap-2">
                <div className="min-w-0 space-y-0.5">
                  <div className="text-[10px] text-slate-400 uppercase font-bold">Dispatch Item Details</div>
                  <div className="flex flex-wrap items-center gap-1.5">
                    <span className="font-bold text-slate-800 truncate">{queryModalItem.itemName}</span>
                    {queryModalItem.modular_type && (
                      <span className={`px-1.5 py-0.5 rounded text-[9px] font-bold uppercase ${queryModalItem.modular_type === 'Full' ? 'bg-emerald-100 text-emerald-800' : 'bg-sky-100 text-sky-800'}`}>
                        {queryModalItem.modular_type}
                      </span>
                    )}
                  </div>
                  <div className="text-[11px] text-slate-500">
                    Client: <span className="font-semibold text-slate-700">{queryModalItem.clientName}</span> ({queryModalItem.clientId}) | ID: #{queryModalItem.id}
                  </div>
                </div>
                <button
                  type="button"
                  onClick={handleAddNewDqClick}
                  className="shrink-0 inline-flex items-center gap-1 rounded-lg bg-indigo-600 px-2.5 py-1.5 text-[11px] font-bold text-white hover:bg-indigo-700 cursor-pointer"
                >
                  <Plus className="w-3.5 h-3.5" />
                  <span>Add New Query</span>
                </button>
              </div>

              <div className="space-y-1.5">
                <div className="flex items-center justify-between">
                  <span className="text-[11px] font-bold uppercase tracking-wide text-slate-700">
                    Saved Queries Ready to Submit ({dqSavedQueries.length})
                  </span>
                </div>
                {dqSavedQueries.length === 0 ? (
                  <div className="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-3 py-2.5 text-center text-[11px] text-slate-500">
                    No queries saved yet. Fill the query form below and click <strong>Save Query</strong>.
                  </div>
                ) : (
                  <div className="space-y-2">
                    {dqSavedQueries.map((item, idx) => (
                      <div
                        key={`dq-saved-${idx}`}
                        className={`rounded-xl border p-2.5 space-y-1 ${
                          dqEditingIndex === idx ? 'border-indigo-400 bg-indigo-50/50' : 'border-slate-200 bg-white'
                        }`}
                      >
                        <div className="flex items-start justify-between gap-2">
                          <div className="font-bold text-slate-900">
                            #{idx + 1} — {item.queryType}
                          </div>
                          <div className="flex items-center gap-1 shrink-0">
                            <button
                              type="button"
                              onClick={() => handleEditDqSaved(idx)}
                              aria-label={`Edit query ${idx + 1}`}
                              className="rounded-md border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] font-bold text-slate-700 hover:bg-slate-100 inline-flex items-center gap-1 cursor-pointer"
                            >
                              <Pencil className="w-3 h-3" />
                              <span>Edit</span>
                            </button>
                            <button
                              type="button"
                              onClick={() => handleRemoveDqSaved(idx)}
                              aria-label={`Remove query ${idx + 1}`}
                              className="rounded-md border border-rose-200 bg-rose-50 px-2 py-1 text-[10px] font-bold text-rose-700 hover:bg-rose-100 inline-flex items-center cursor-pointer"
                            >
                              <Trash2 className="w-3 h-3" />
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
                        {item.fileUrl ? (
                          <button
                            type="button"
                            onClick={() =>
                              setPreviewMedia({
                                url: item.fileUrl,
                                fileName: item.origName,
                                kind: item.isVideo ? 'video' : item.isImage ? 'image' : getMediaKind(item.origName || item.fileUrl),
                              })
                            }
                            className="inline-flex items-center gap-1 rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 cursor-pointer"
                          >
                            <CheckCircle2 className="w-3 h-3" />
                            <span>{item.origName || item.uploadedFileName}</span>
                          </button>
                        ) : (
                          <span className="inline-flex items-center gap-1 rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">
                            <CheckCircle2 className="w-3 h-3" />
                            <span>{item.origName || item.uploadedFileName}</span>
                          </span>
                        )}
                      </div>
                    ))}
                  </div>
                )}
              </div>

              {dqBatchWarning && (
                <div
                  role="alert"
                  className="bg-red-50 border border-red-200 text-red-700 rounded-md px-3 py-2 flex items-start space-x-2 text-[11px] font-semibold"
                >
                  <AlertCircle className="w-4 h-4 shrink-0 text-red-600 mt-0.5" />
                  <span>{dqBatchWarning}</span>
                </div>
              )}

              {dqEditorOpen && (
                <div className="rounded-xl border border-slate-300 bg-white p-3 space-y-3">
                  <div className="flex items-center justify-between border-b border-slate-100 pb-2">
                    <span className="font-bold text-slate-800">
                      {dqEditingIndex !== null
                        ? `Edit Saved Query #${dqEditingIndex + 1}`
                        : `Query Entry #${dqSavedQueries.length + 1}`}
                    </span>
                    {dqEditingIndex !== null && (
                      <span className="rounded bg-indigo-100 px-2 py-0.5 text-[10px] font-bold text-indigo-700">
                        Editing
                      </span>
                    )}
                  </div>

                  {queryFormError && (
                    <div
                      role="alert"
                      className="bg-red-50 border border-red-200 text-red-700 rounded-md px-3 py-2 flex items-start space-x-2 text-[11px] font-medium"
                    >
                      <AlertCircle className="w-4 h-4 shrink-0 text-red-600 mt-0.5" />
                      <span>{queryFormError}</span>
                    </div>
                  )}

                  {/* Dropdown ABOVE Remarks */}
                  <div>
                    <label htmlFor="dq-query-type" className="block text-slate-700 font-bold mb-1">
                      Query Type <span className="text-red-500" aria-hidden="true">*</span>
                    </label>
                    <select
                      ref={dqTypeSelectRef}
                      id="dq-query-type"
                      name="query_type"
                      value={queryType}
                      onChange={(e) => handleQueryTypeChange(e.target.value)}
                      autoFocus
                      className="w-full min-h-[42px] bg-white border border-slate-300 rounded-md px-2.5 py-2 text-xs font-medium text-slate-800 focus:outline-none focus:border-red-500 cursor-pointer"
                    >
                      <option value="">-- Select Query Type --</option>
                      {DISPATCH_QUERY_TYPES.map((opt) => (
                        <option key={opt} value={opt}>
                          {opt}
                        </option>
                      ))}
                    </select>
                  </div>

                  {/* Conditional Fields for Option 1 */}
                  {queryType === 'Size Issue — Cut list Error' && (
                    <div className="bg-amber-50/70 border border-amber-200 rounded-lg p-3 space-y-2.5">
                      <div>
                        <label htmlFor="dq-box-no" className="block text-slate-700 font-bold mb-1">
                          Box No <span className="text-red-500" aria-hidden="true">*</span>
                        </label>
                        <input
                          id="dq-box-no"
                          type="text"
                          name="box_no"
                          value={boxNo}
                          onChange={(e) => {
                            setBoxNo(e.target.value);
                            setQueryFormError('');
                          }}
                          placeholder="Enter Box No"
                          className="w-full min-h-[40px] bg-white border border-slate-300 rounded-md px-2.5 py-2 text-xs text-slate-800 focus:outline-none focus:border-red-500"
                        />
                      </div>
                      <div className="grid grid-cols-2 gap-2.5">
                        <div>
                          <label htmlFor="dq-received-size" className="block text-slate-700 font-bold mb-1">
                            Received Size <span className="text-red-500" aria-hidden="true">*</span>
                          </label>
                          <input
                            id="dq-received-size"
                            type="text"
                            name="received_size"
                            value={receivedSize}
                            onChange={(e) => {
                              setReceivedSize(e.target.value);
                              setQueryFormError('');
                            }}
                            placeholder="e.g. 600x450 mm"
                            className="w-full min-h-[40px] bg-white border border-slate-300 rounded-md px-2.5 py-2 text-xs text-slate-800 focus:outline-none focus:border-red-500"
                          />
                        </div>
                        <div>
                          <label htmlFor="dq-required-size-opt1" className="block text-slate-700 font-bold mb-1">
                            Required Size <span className="text-red-500" aria-hidden="true">*</span>
                          </label>
                          <input
                            id="dq-required-size-opt1"
                            type="text"
                            name="required_size"
                            value={requiredSize}
                            onChange={(e) => {
                              setRequiredSize(e.target.value);
                              setQueryFormError('');
                            }}
                            placeholder="e.g. 650x450 mm"
                            className="w-full min-h-[40px] bg-white border border-slate-300 rounded-md px-2.5 py-2 text-xs text-slate-800 focus:outline-none focus:border-red-500"
                          />
                        </div>
                      </div>
                    </div>
                  )}

                  {/* Conditional Fields for Option 2 */}
                  {queryType === 'Validation Error / Additional Requirement' && (
                    <div className="bg-sky-50/70 border border-sky-200 rounded-lg p-3 space-y-2.5">
                      <div>
                        <label htmlFor="dq-box-no-area" className="block text-slate-700 font-bold mb-1">
                          Box No or Area <span className="text-red-500" aria-hidden="true">*</span>
                        </label>
                        <input
                          id="dq-box-no-area"
                          type="text"
                          name="box_no_or_area"
                          value={boxNoOrArea}
                          onChange={(e) => {
                            setBoxNoOrArea(e.target.value);
                            setQueryFormError('');
                          }}
                          placeholder="Enter Box No or Area (e.g. Kitchen Tall Unit)"
                          className="w-full min-h-[40px] bg-white border border-slate-300 rounded-md px-2.5 py-2 text-xs text-slate-800 focus:outline-none focus:border-red-500"
                        />
                      </div>
                      <div>
                        <label htmlFor="dq-reason" className="block text-slate-700 font-bold mb-1">
                          Reason of Requirement <span className="text-red-500" aria-hidden="true">*</span>
                        </label>
                        <input
                          id="dq-reason"
                          type="text"
                          name="reason_of_requirement"
                          value={reasonOfRequirement}
                          onChange={(e) => {
                            setReasonOfRequirement(e.target.value);
                            setQueryFormError('');
                          }}
                          placeholder="Enter reason of requirement"
                          className="w-full min-h-[40px] bg-white border border-slate-300 rounded-md px-2.5 py-2 text-xs text-slate-800 focus:outline-none focus:border-red-500"
                        />
                      </div>
                      <div>
                        <label htmlFor="dq-required-size-opt2" className="block text-slate-700 font-bold mb-1">
                          Required Size <span className="text-red-500" aria-hidden="true">*</span>
                        </label>
                        <input
                          id="dq-required-size-opt2"
                          type="text"
                          name="required_size"
                          value={requiredSize}
                          onChange={(e) => {
                            setRequiredSize(e.target.value);
                            setQueryFormError('');
                          }}
                          placeholder="Enter required size"
                          className="w-full min-h-[40px] bg-white border border-slate-300 rounded-md px-2.5 py-2 text-xs text-slate-800 focus:outline-none focus:border-red-500"
                        />
                      </div>
                    </div>
                  )}

                  {/* Remarks */}
                  <div>
                    <label htmlFor="dq-remarks" className="block text-slate-700 font-bold mb-1">
                      Remarks <span className="text-red-500" aria-hidden="true">*</span>
                    </label>
                    <textarea
                      id="dq-remarks"
                      name="remarks"
                      rows={2}
                      value={queryRemark}
                      onChange={(e) => {
                        setQueryRemark(e.target.value);
                        setQueryFormError('');
                      }}
                      className="w-full bg-white border border-slate-300 rounded-md p-2.5 text-xs text-slate-800 focus:outline-none focus:border-red-500 shadow-2xs resize-y"
                      placeholder="Enter dispatch query remarks..."
                    />
                  </div>

                  {/* Mandatory Upload File (Image, Video, PDF) with Live Processing Progress Bar */}
                  <div>
                    <label htmlFor="dq-file-upload" className="block text-slate-700 font-bold mb-1">
                      Upload File <span className="text-red-500" aria-hidden="true">*</span>
                      <span className="text-slate-400 font-normal ml-1">(Image, Video, or PDF — Mandatory)</span>
                    </label>
                    <div className="border border-slate-300 rounded-lg p-2.5 bg-slate-50/60 space-y-2.5">
                      <div className="flex items-center gap-2">
                        <input
                          ref={fileInputRef}
                          id="dq-file-upload"
                          type="file"
                          accept="image/*,video/*,.pdf,.jpg,.jpeg,.png,.gif,.webp,.mp4,.mov,.webm,.avi,.mkv,.m4v,.3gp"
                          onChange={handleQueryFileChange}
                          className="block w-full text-xs text-slate-600 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-red-50 file:text-red-700 hover:file:bg-red-100 cursor-pointer"
                        />
                      </div>

                      {/* Live Upload Progress Bar & Processing Status */}
                      {uploadState !== 'idle' && (
                        <div
                          role="status"
                          aria-live="polite"
                          className={`rounded-md border p-2.5 space-y-1.5 ${
                            uploadState === 'done'
                              ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                              : uploadState === 'error'
                                ? 'bg-red-50 border-red-200 text-red-700'
                                : 'bg-sky-50 border-sky-200 text-sky-800'
                          }`}
                        >
                          <div className="flex items-center justify-between gap-2 text-[11px] font-bold">
                            <span className="flex items-center space-x-1.5 truncate">
                              {uploadState === 'uploading' && (
                                <Upload className="w-3.5 h-3.5 animate-pulse text-sky-600 shrink-0" />
                              )}
                              {uploadState === 'done' && (
                                <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
                              )}
                              {uploadState === 'error' && (
                                <AlertCircle className="w-3.5 h-3.5 text-red-600 shrink-0" />
                              )}
                              <span className="truncate">
                                {uploadState === 'error' ? uploadError : uploadStatusText}
                              </span>
                            </span>
                            {uploadState === 'uploading' && (
                              <span className="font-mono shrink-0">{uploadProgress}%</span>
                            )}
                          </div>

                          {uploadState === 'uploading' && (
                            <div className="space-y-1">
                              <progress
                                value={uploadProgress}
                                max={100}
                                aria-label="Upload processing progress"
                                className="w-full h-2 accent-sky-600 rounded overflow-hidden"
                              />
                              {uploadTotalBytes > 0 && (
                                <div className="text-[10px] text-sky-700 flex justify-between">
                                  <span>{formatBytes(uploadLoadedBytes)} uploaded</span>
                                  <span>Total: {formatBytes(uploadTotalBytes)}</span>
                                </div>
                              )}
                            </div>
                          )}

                          {uploadState === 'error' && selectedFile && queryModalItem && (
                            <button
                              type="button"
                              onClick={() => startMediaUpload(selectedFile, queryModalItem)}
                              className="text-[11px] font-bold text-red-700 underline hover:text-red-900 cursor-pointer"
                            >
                              Retry Upload
                            </button>
                          )}
                        </div>
                      )}

                      {/* Selected / Uploaded Media Preview */}
                      {(selectedFile || uploadedMedia?.file_url) && localPreviewUrl && uploadState !== 'error' && (
                        <div className="bg-white border border-slate-200 rounded-md p-2 space-y-1.5">
                          {getMediaKind(selectedFile?.name || uploadedMedia?.orig_name || localPreviewUrl) === 'video' ? (
                            <video
                              src={localPreviewUrl}
                              controls
                              playsInline
                              preload="metadata"
                              className="w-full max-h-44 rounded bg-black object-contain"
                            />
                          ) : getMediaKind(selectedFile?.name || uploadedMedia?.orig_name || localPreviewUrl) === 'image' ? (
                            <img
                              src={localPreviewUrl}
                              alt={selectedFile?.name || uploadedMedia?.orig_name || 'Uploaded media'}
                              className="w-full max-h-40 rounded object-contain bg-slate-50"
                            />
                          ) : (
                            <div className="flex items-center space-x-2 text-[11px] text-slate-700 py-1 px-1.5">
                              <FileText className="w-4 h-4 text-red-500 shrink-0" />
                              <span className="truncate font-semibold">{selectedFile?.name || uploadedMedia?.orig_name || 'Document'}</span>
                            </div>
                          )}
                        </div>
                      )}
                    </div>
                  </div>

                  <div className="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button
                      type="button"
                      onClick={handleDiscardDqDraft}
                      className="rounded-lg border border-slate-200 px-3 py-1.5 text-[11px] font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer"
                    >
                      Discard Draft
                    </button>
                    <button
                      type="button"
                      disabled={uploadState !== 'done' || !uploadedMedia?.file_name || !queryType}
                      onClick={handleSaveDqEntry}
                      className="inline-flex items-center gap-1 rounded-lg bg-indigo-600 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-45 cursor-pointer"
                    >
                      <Save className="w-3.5 h-3.5" />
                      <span>{dqEditingIndex !== null ? 'Update Saved Query' : 'Save Query'}</span>
                    </button>
                  </div>
                </div>
              )}
            </div>

            <div className="px-4 py-3 flex items-center justify-between gap-2 border-t border-slate-200 bg-slate-50 shrink-0">
              <span className="text-[10px] text-slate-500">
                {uploadState === 'uploading'
                  ? 'Upload in progress...'
                  : !isQueryEntryReady && dqSavedQueries.length === 0
                    ? 'Fill query, upload file, and click Save Query.'
                    : `${dqSavedQueries.length} quer${dqSavedQueries.length === 1 ? 'y' : 'ies'} ready.`}
              </span>

              <div className="flex items-center justify-end space-x-2 shrink-0">
                <button
                  type="button"
                  disabled={isSubmittingQuery}
                  onClick={requestCloseAddQueryModal}
                  className="px-4 py-2 bg-white border border-slate-300 text-slate-700 font-semibold rounded-lg text-xs hover:bg-slate-50 transition-colors cursor-pointer"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  disabled={isSubmittingQuery || dqSavedQueries.length === 0 || uploadState === 'uploading'}
                  className="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-45 disabled:cursor-not-allowed text-white font-bold rounded-lg text-xs transition-colors shadow-sm cursor-pointer flex items-center space-x-1.5"
                >
                  {isSubmittingQuery ? (
                    <>
                      <RotateCcw className="w-3.5 h-3.5 animate-spin" />
                      <span>Submitting...</span>
                    </>
                  ) : (
                    <>
                      <Send className="w-3.5 h-3.5" />
                      <span>Submit All Queries ({dqSavedQueries.length})</span>
                    </>
                  )}
                </button>
              </div>
            </div>
          </form>
        )}
      </dialog>

      {/* ================= MEDIA PREVIEW MODAL (Video / Image) ================= */}
      <dialog
        ref={previewDialogRef}
        aria-labelledby="dispatch-media-preview-title"
        onCancel={(e) => {
          e.preventDefault();
          setPreviewMedia(null);
        }}
        className="m-auto p-0 rounded-xl max-w-lg w-[calc(100%-2rem)] overflow-hidden shadow-2xl border border-slate-200 bg-white"
      >
        {previewMedia && (
          <div className="flex flex-col max-h-[90dvh]">
            <div className="bg-slate-900 px-4 py-3 text-white flex items-center justify-between gap-3">
              <div className="flex items-center space-x-2 min-w-0">
                {previewMedia.kind === 'video' ? (
                  <Video className="w-4 h-4 text-purple-400 shrink-0" />
                ) : (
                  <ImageIcon className="w-4 h-4 text-sky-400 shrink-0" />
                )}
                <h1 id="dispatch-media-preview-title" className="text-xs font-bold truncate">
                  {previewMedia.fileName}
                </h1>
              </div>
              <button
                type="button"
                onClick={() => setPreviewMedia(null)}
                aria-label="Close media preview"
                className="text-white/80 hover:text-white cursor-pointer font-bold text-base shrink-0"
              >
                ✕
              </button>
            </div>

            <div className="p-3 bg-slate-950 flex items-center justify-center overflow-auto">
              {previewMedia.kind === 'video' ? (
                <video
                  src={previewMedia.url}
                  controls
                  autoPlay
                  playsInline
                  className="w-full max-h-[65dvh] rounded"
                />
              ) : (
                <img
                  src={previewMedia.url}
                  alt={previewMedia.fileName}
                  className="max-w-full max-h-[65dvh] rounded object-contain"
                />
              )}
            </div>

            <div className="p-3 bg-white border-t border-slate-200 flex items-center justify-between text-xs">
              <button
                type="button"
                onClick={() => openUrl(previewMedia.url)}
                className="text-sky-600 hover:underline font-semibold flex items-center space-x-1 cursor-pointer"
              >
                <span>Open in New Tab</span>
                <ExternalLink className="w-3.5 h-3.5" />
              </button>
              <button
                type="button"
                onClick={() => setPreviewMedia(null)}
                className="px-4 py-1.5 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded cursor-pointer"
              >
                Close
              </button>
            </div>
          </div>
        )}
      </dialog>

      {/* ================= MODAL 2: STEP 2 DISPATCH ITEM APPROVAL ================= */}
      <dialog
        ref={approveDialogRef}
        aria-labelledby="approve-step-title"
        onCancel={(e) => {
          e.preventDefault();
          setApproveModalItem(null);
        }}
        className="m-auto p-0 rounded-xl max-w-md w-[calc(100%-2rem)] overflow-hidden shadow-2xl border border-slate-200 bg-white"
      >
        {approveModalItem && (
          <div className="max-h-[90dvh] flex flex-col">
            <div className="bg-emerald-600 px-4 py-3 text-white flex items-center justify-between shrink-0">
              <div className="flex items-center space-x-2">
                <ShieldCheck className="w-4 h-4" />
                <h3 id="approve-step-title" className="text-sm font-bold">Dispatch Item Acceptance</h3>
              </div>
              <button type="button" onClick={() => setApproveModalItem(null)} className="text-white/80 hover:text-white cursor-pointer font-bold">✕</button>
            </div>
            <form onSubmit={handleApproveSubmit} className="p-4 space-y-3 text-xs overflow-y-auto">
              <div className="bg-slate-50 p-2.5 rounded-lg border border-slate-200">
                <div className="flex flex-wrap items-center gap-1.5">
                  <span className="font-bold text-slate-900">{approveModalItem.itemName}</span>
                  {approveModalItem.modular_type && (
                    <span className={`px-1.5 py-0.5 rounded text-[9px] font-bold uppercase ${approveModalItem.modular_type === 'Full' ? 'bg-emerald-100 text-emerald-800' : 'bg-sky-100 text-sky-800'}`}>
                      {approveModalItem.modular_type}
                    </span>
                  )}
                </div>
                <div className="text-[11px] text-slate-500">{approveModalItem.clientName} ({approveModalItem.clientId})</div>
              </div>

              {approveError && (
                <div className="bg-red-50 border border-red-200 text-red-700 rounded-md px-3 py-2 text-[11px] font-medium flex items-center space-x-1.5">
                  <AlertCircle className="w-4 h-4 shrink-0" />
                  <span>{approveError}</span>
                </div>
              )}

              <div>
                <label className="block text-slate-700 font-bold mb-1">Decision <span className="text-red-500">*</span></label>
                <select
                  value={approveDecision}
                  onChange={(e) => {
                    setApproveDecision(e.target.value as 'Approved' | 'Reject');
                    setApproveError('');
                  }}
                  className="w-full bg-white border border-slate-300 rounded-md p-2 text-xs font-medium text-slate-800"
                >
                  <option value="Approved">Accepted</option>
                  <option value="Reject">Reject</option>
                </select>
              </div>

              {approveDecision === 'Reject' && (
                <div>
                  <label className="block text-slate-700 font-bold mb-1">Rejection Remarks <span className="text-red-500">*</span></label>
                  <textarea
                    rows={3}
                    value={approveRemark}
                    onChange={(e) => setApproveRemark(e.target.value)}
                    placeholder="Enter rejection remarks..."
                    required
                    className="w-full bg-white border border-slate-300 rounded-md p-2 text-xs text-slate-800"
                  />
                </div>
              )}

              <StepMediaUploaderBox
                key={`approve-${approveModalItem.id}-${approveModalNonce}`}
                authToken={authToken}
                designId={approveModalItem.id}
                clientId={getNumericClientId(approveModalItem)}
                step="approve"
                required={approveDecision === 'Approved'}
                label="Upload Proof (Photo / Video)"
                helperText="Upload photo/video. Submit enables once upload completes."
                uploadedFiles={approveMedia}
                isUploading={approveUploading}
                onUploadingChange={setApproveUploading}
                onUploadedChange={setApproveMedia}
                onPreview={(url, fileName, kind) => setPreviewMedia({ url, fileName, kind })}
              />

              <div className="pt-2 flex items-center justify-end space-x-2 border-t border-slate-100">
                <button type="button" onClick={() => setApproveModalItem(null)} className="px-3.5 py-2 bg-white border border-slate-300 text-slate-700 font-semibold rounded text-xs cursor-pointer">Cancel</button>
                <button
                  type="submit"
                  disabled={approveSubmitting || approveUploading || (approveDecision === 'Approved' && approveMedia.length === 0) || (approveDecision === 'Reject' && !approveRemark.trim())}
                  className="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold rounded text-xs cursor-pointer"
                >
                  {approveSubmitting ? 'Submitting...' : 'Submit'}
                </button>
              </div>
            </form>
          </div>
        )}
      </dialog>

      {/* ================= MODAL 3: STEP 3 FIELD DISPATCHER CHECK ================= */}
      <dialog
        ref={fieldDialogRef}
        aria-labelledby="field-check-step-title"
        onCancel={(e) => {
          e.preventDefault();
          setFieldModalItem(null);
        }}
        className="m-auto p-0 rounded-xl max-w-md w-[calc(100%-2rem)] overflow-hidden shadow-2xl border border-slate-200 bg-white"
      >
        {fieldModalItem && (
          <div className="max-h-[90dvh] flex flex-col">
            <div className="bg-slate-900 px-4 py-3 text-white flex items-center justify-between shrink-0">
              <div className="flex items-center space-x-2">
                <Truck className="w-4 h-4 text-amber-400" />
                <h3 id="field-check-step-title" className="text-sm font-bold">Field Dispatcher Check</h3>
              </div>
              <button type="button" onClick={() => setFieldModalItem(null)} className="text-white/80 hover:text-white cursor-pointer font-bold">✕</button>
            </div>
            <form onSubmit={handleFieldCheckSubmit} className="p-4 space-y-3 text-xs overflow-y-auto">
              <div className="bg-slate-50 p-2.5 rounded-lg border border-slate-200">
                <div className="flex flex-wrap items-center gap-1.5">
                  <span className="font-bold text-slate-900">{fieldModalItem.itemName}</span>
                  {fieldModalItem.modular_type && (
                    <span className={`px-1.5 py-0.5 rounded text-[9px] font-bold uppercase ${fieldModalItem.modular_type === 'Full' ? 'bg-emerald-100 text-emerald-800' : 'bg-sky-100 text-sky-800'}`}>
                      {fieldModalItem.modular_type}
                    </span>
                  )}
                </div>
                <div className="text-[11px] text-slate-500">{fieldModalItem.clientName} ({fieldModalItem.clientId})</div>
              </div>

              {fieldError && (
                <div className="bg-red-50 border border-red-200 text-red-700 rounded-md px-3 py-2 text-[11px] font-medium flex items-center space-x-1.5">
                  <AlertCircle className="w-4 h-4 shrink-0" />
                  <span>{fieldError}</span>
                </div>
              )}

              <StepMediaUploaderBox
                key={`field-${fieldModalItem.id}-${fieldModalNonce}`}
                authToken={authToken}
                designId={fieldModalItem.id}
                clientId={getNumericClientId(fieldModalItem)}
                step="field_check"
                required={true}
                label="Upload Field Check Photo / Video"
                helperText="Upload photo or video proof. Button enables after upload completes."
                uploadedFiles={fieldMedia}
                isUploading={fieldUploading}
                onUploadingChange={setFieldUploading}
                onUploadedChange={setFieldMedia}
                onPreview={(url, fileName, kind) => setPreviewMedia({ url, fileName, kind })}
              />

              <div>
                <label className="block text-slate-700 font-bold mb-1">Field Dispatch Remarks <span className="text-red-500">*</span></label>
                <textarea
                  rows={3}
                  value={fieldRemark}
                  onChange={(e) => setFieldRemark(e.target.value)}
                  placeholder="Enter Field Dispatcher check remarks..."
                  required
                  className="w-full bg-white border border-slate-300 rounded-md p-2 text-xs text-slate-800"
                />
              </div>

              <div className="pt-2 flex items-center justify-end space-x-2 border-t border-slate-100">
                <button type="button" onClick={() => setFieldModalItem(null)} className="px-3.5 py-2 bg-white border border-slate-300 text-slate-700 font-semibold rounded text-xs cursor-pointer">Cancel</button>
                <button
                  type="submit"
                  disabled={fieldSubmitting || fieldUploading || fieldMedia.length === 0 || !fieldRemark.trim()}
                  className="px-4 py-2 bg-slate-900 hover:bg-slate-800 disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold rounded text-xs cursor-pointer"
                >
                  {fieldSubmitting ? 'Submitting...' : 'Submit Field Check'}
                </button>
              </div>
            </form>
          </div>
        )}
      </dialog>

      {/* ================= MODAL 4: STEP 4 DISPATCH STATUS (Item Received + Photo/Video) ================= */}
      <dialog
        ref={statusDialogRef}
        aria-labelledby="dispatch-status-step-title"
        onCancel={(e) => {
          e.preventDefault();
          setStatusModalItem(null);
        }}
        className="m-auto p-0 rounded-xl max-w-md w-[calc(100%-2rem)] overflow-hidden shadow-2xl border border-slate-200 bg-white"
      >
        {statusModalItem && (
          <div className="max-h-[90dvh] flex flex-col">
            <div className="bg-orange-500 px-4 py-3 text-white flex items-center justify-between shrink-0">
              <h3 id="dispatch-status-step-title" className="text-sm font-bold tracking-wide">Dispatch Status (Item Received)</h3>
              <button type="button" onClick={() => setStatusModalItem(null)} className="text-white/80 hover:text-white cursor-pointer font-bold">✕</button>
            </div>

            <form onSubmit={handleStatusUpdate} className="p-4 space-y-3 text-xs overflow-y-auto">
              <div className="bg-slate-50 p-2.5 rounded-lg border border-slate-200">
                <div className="flex flex-wrap items-center gap-1.5">
                  <span className="font-bold text-slate-900">{statusModalItem.itemName}</span>
                  {statusModalItem.modular_type && (
                    <span className={`px-1.5 py-0.5 rounded text-[9px] font-bold uppercase ${statusModalItem.modular_type === 'Full' ? 'bg-emerald-100 text-emerald-800' : 'bg-sky-100 text-sky-800'}`}>
                      {statusModalItem.modular_type}
                    </span>
                  )}
                </div>
                <div className="text-[11px] text-slate-500">{statusModalItem.clientName} ({statusModalItem.clientId})</div>
              </div>

              {receivedError && (
                <div className="bg-red-50 border border-red-200 text-red-700 rounded-md px-3 py-2 text-[11px] font-medium flex items-center space-x-1.5">
                  <AlertCircle className="w-4 h-4 shrink-0" />
                  <span>{receivedError}</span>
                </div>
              )}

              <div>
                <label className="block text-slate-700 font-bold mb-1">Item Received ? <span className="text-red-500">*</span></label>
                <select
                  value={receivedChoice}
                  onChange={(e) => {
                    setReceivedChoice(e.target.value as 'Select' | 'Yes' | 'No');
                    setReceivedError('');
                  }}
                  className="w-full bg-white border border-slate-300 rounded-md p-2 text-xs font-medium text-slate-800 focus:outline-none focus:border-orange-500 cursor-pointer"
                >
                  <option value="Select">Select</option>
                  <option value="Yes">Yes</option>
                  <option value="No">No</option>
                </select>
              </div>

              {receivedChoice === 'Yes' && (
                <div>
                  <label className="block text-slate-700 font-bold mb-1">Received Date</label>
                  <input
                    type="date"
                    value={receivedDate}
                    onChange={(e) => setReceivedDate(e.target.value)}
                    className="w-full bg-white border border-slate-300 rounded-md p-2 text-xs text-slate-800"
                  />
                </div>
              )}

              <StepMediaUploaderBox
                key={`status-${statusModalItem.id}-${statusModalNonce}`}
                authToken={authToken}
                designId={statusModalItem.id}
                clientId={getNumericClientId(statusModalItem)}
                step="status"
                required={receivedChoice === 'Yes'}
                label="Upload Item Received Proof (Photo / Video)"
                helperText="Mandatory when Item Received is Yes."
                uploadedFiles={receivedMedia}
                isUploading={receivedUploading}
                onUploadingChange={setReceivedUploading}
                onUploadedChange={setReceivedMedia}
                onPreview={(url, fileName, kind) => setPreviewMedia({ url, fileName, kind })}
              />

              <div className="pt-2 flex items-center justify-end space-x-2 border-t border-slate-100">
                <button
                  type="button"
                  onClick={() => setStatusModalItem(null)}
                  className="px-3.5 py-2 bg-white border border-slate-300 text-slate-700 font-semibold rounded text-xs hover:bg-slate-50 cursor-pointer"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  disabled={receivedSubmitting || receivedUploading || receivedChoice === 'Select' || (receivedChoice === 'Yes' && receivedMedia.length === 0)}
                  className="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold rounded text-xs shadow-sm cursor-pointer"
                >
                  {receivedSubmitting ? 'Updating...' : 'Update'}
                </button>
              </div>
            </form>
          </div>
        )}
      </dialog>

      {/* ================= MODAL 5: STEP 6 RESOLVE / RE-DISPATCH ITEM QUERY ================= */}
      <dialog
        ref={resolveDialogRef}
        aria-labelledby="resolve-query-step-title"
        onCancel={(e) => {
          e.preventDefault();
          setResolveTarget(null);
        }}
        className="m-auto p-0 rounded-xl max-w-md w-[calc(100%-2rem)] overflow-hidden shadow-2xl border border-slate-200 bg-white"
      >
        {resolveTarget && (() => {
          const rdInfoModal = resolveTarget.query.linked_redispatch;
          const rdModalBusy = Boolean(rdInfoModal && rdInfoModal.status !== 'Reject' && Number(rdInfoModal.is_recived) !== 1);
          const mQcode = resolveTarget.query.query_code || `MOD-QRY-${String(resolveTarget.query.id).padStart(5, '0')}`;
          return (
            <div className="max-h-[90dvh] flex flex-col">
              <div className={`px-4 py-3 text-white flex items-center justify-between shrink-0 ${resolutionAction === 'redispatch' ? 'bg-purple-700' : 'bg-emerald-600'}`}>
                <h3 id="resolve-query-step-title" className="text-sm font-bold tracking-wide">
                  {resolutionAction === 'redispatch' ? 'Initiate Query Re-Dispatch' : 'Resolve Item Query'}
                </h3>
                <button
                  type="button"
                  onClick={() => setResolveTarget(null)}
                  className="text-white/80 hover:text-white cursor-pointer font-bold"
                >
                  ✕
                </button>
              </div>

              <form onSubmit={handleResolveQuerySubmit} className="p-4 space-y-3 text-xs overflow-y-auto">
                <div className="bg-slate-50 p-2.5 rounded-lg border border-slate-200 space-y-1">
                  <div className="flex flex-wrap items-center gap-1.5">
                    <span className="px-1.5 py-0.5 rounded bg-slate-900 text-white font-mono text-[10px] font-bold">
                      {mQcode}
                    </span>
                    <span className="font-bold text-slate-900">{resolveTarget.item.itemName}</span>
                  </div>
                  <div className="text-[11px] text-slate-500">
                    {resolveTarget.item.clientName} ({resolveTarget.item.clientId})
                  </div>
                  {resolveTarget.query.query_type && (
                    <span className="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                      {resolveTarget.query.query_type}
                    </span>
                  )}
                  <div className="text-[11px] text-slate-700 pt-1">
                    <strong>Raised Query:</strong> {resolveTarget.query.remarks}
                  </div>
                </div>

                {resolveError && (
                  <div className="bg-red-50 border border-red-200 text-red-700 rounded-md px-3 py-2 text-[11px] font-medium flex items-center space-x-1.5">
                    <AlertCircle className="w-4 h-4 shrink-0" />
                    <span>{resolveError}</span>
                  </div>
                )}

                <div className="space-y-2">
                  <label className="block text-slate-700 font-bold">
                    Resolution Outcome <span className="text-red-500">*</span>
                  </label>
                  <label className="flex items-start gap-2 p-2.5 rounded-lg border border-emerald-300 bg-emerald-50/70 cursor-pointer">
                    <input
                      type="radio"
                      name="mobile_resolution_action"
                      checked={resolutionAction === 'resolve'}
                      onChange={() => setResolutionAction('resolve')}
                      className="mt-0.5"
                    />
                    <span>
                      <strong className="text-emerald-900 block">Final Resolve (Close with Comment)</strong>
                      <span className="text-[10.5px] text-emerald-700">Mark permanently Resolved with closing comment.</span>
                    </span>
                  </label>
                  <label className={`flex items-start gap-2 p-2.5 rounded-lg border border-purple-300 bg-purple-50/70 ${rdModalBusy ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer'}`}>
                    <input
                      type="radio"
                      name="mobile_resolution_action"
                      disabled={rdModalBusy}
                      checked={resolutionAction === 'redispatch'}
                      onChange={() => setResolutionAction('redispatch')}
                      className="mt-0.5"
                    />
                    <span>
                      <strong className="text-purple-900 block">Not Resolved — Initiate Re-Dispatch</strong>
                      <span className="text-[10.5px] text-purple-700">
                        {rdModalBusy ? 'Re-Dispatch is already in progress.' : 'Starts linked Re-Dispatch through Step 1 → Step 4 before Final Resolve.'}
                      </span>
                    </span>
                  </label>
                </div>

                <div>
                  <label className="block text-slate-700 font-bold mb-1">
                    {resolutionAction === 'redispatch' ? 'Re-Dispatch Comment' : 'Final Resolution Comment'} <span className="text-red-500">*</span>
                  </label>
                  <textarea
                    rows={3}
                    required
                    value={resolveRemarks}
                    onChange={(e) => {
                      setResolveRemarks(e.target.value);
                      setResolveError('');
                    }}
                    placeholder="Enter comment / action details..."
                    className="w-full bg-white border border-slate-300 rounded-md p-2 text-xs text-slate-800 focus:outline-none focus:border-emerald-500"
                  />
                </div>

                <StepMediaUploaderBox
                  key={`resolve-${resolveTarget.query.id}-${resolveModalNonce}`}
                  authToken={authToken}
                  designId={resolveTarget.item.id}
                  queryId={resolveTarget.query.id}
                  clientId={getNumericClientId(resolveTarget.item)}
                  step="resolve_query"
                  required={false}
                  label="Upload Proof (Optional — Photo / Video / PDF)"
                  helperText="Optional proof upload. Submit enables after upload completes."
                  uploadedFiles={resolveMedia}
                  isUploading={resolveUploading}
                  onUploadingChange={setResolveUploading}
                  onUploadedChange={setResolveMedia}
                  onPreview={(url, fileName, kind) => setPreviewMedia({ url, fileName, kind })}
                />

                <div className="pt-2 flex items-center justify-end space-x-2 border-t border-slate-100">
                  <button
                    type="button"
                    onClick={() => setResolveTarget(null)}
                    className="px-3.5 py-2 bg-white border border-slate-300 text-slate-700 font-semibold rounded text-xs hover:bg-slate-50 cursor-pointer"
                  >
                    Cancel
                  </button>
                  <button
                    type="submit"
                    disabled={resolveSubmitting || resolveUploading || !resolveRemarks.trim()}
                    className={`px-4 py-2 disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold rounded text-xs shadow-sm cursor-pointer ${resolutionAction === 'redispatch' ? 'bg-purple-600 hover:bg-purple-700' : 'bg-emerald-600 hover:bg-emerald-700'}`}
                  >
                    {resolveSubmitting ? 'Saving...' : (resolutionAction === 'redispatch' ? 'Initiate Re-Dispatch' : 'Mark Final Resolved')}
                  </button>
                </div>
              </form>
            </div>
          );
        })()}
      </dialog>

      {/* ================= MODAL 6: ADD QUERY COMMENT ================= */}
      <dialog
        ref={commentDialogRef}
        onCancel={(e) => {
          e.preventDefault();
          setCommentTarget(null);
        }}
        className="m-auto p-0 rounded-xl max-w-md w-[calc(100%-2rem)] overflow-hidden shadow-2xl border border-slate-200 bg-white"
      >
        {commentTarget && (
          <div className="max-h-[90dvh] flex flex-col">
            <div className="bg-slate-900 px-4 py-3 text-white flex items-center justify-between shrink-0">
              <h3 className="text-sm font-bold tracking-wide">
                Add Comment ({commentTarget.query.query_code || `MOD-QRY-${String(commentTarget.query.id).padStart(5, '0')}`})
              </h3>
              <button type="button" onClick={() => setCommentTarget(null)} className="text-white/80 hover:text-white font-bold cursor-pointer">✕</button>
            </div>
            <form onSubmit={handleCommentQuerySubmit} className="p-4 space-y-3 text-xs overflow-y-auto">
              {commentError && (
                <div className="bg-red-50 border border-red-200 text-red-700 rounded-md px-3 py-2 text-[11px] font-medium">
                  {commentError}
                </div>
              )}
              <div>
                <label className="block text-slate-700 font-bold mb-1">Comment <span className="text-red-500">*</span></label>
                <textarea
                  rows={3}
                  required
                  value={commentText}
                  onChange={(e) => setCommentText(e.target.value)}
                  placeholder="Enter comment on this query..."
                  className="w-full bg-white border border-slate-300 rounded-md p-2 text-xs text-slate-800"
                />
              </div>
              <StepMediaUploaderBox
                key={`comment-${commentTarget.query.id}-${commentModalNonce}`}
                authToken={authToken}
                designId={commentTarget.item.id}
                queryId={commentTarget.query.id}
                clientId={getNumericClientId(commentTarget.item)}
                step="resolve_query"
                required={false}
                label="Attach Proof / File (Optional)"
                uploadedFiles={commentMedia}
                isUploading={commentUploading}
                onUploadingChange={setCommentUploading}
                onUploadedChange={setCommentMedia}
                onPreview={(url, fileName, kind) => setPreviewMedia({ url, fileName, kind })}
              />
              <div className="pt-2 flex justify-end gap-2 border-t border-slate-100">
                <button type="button" onClick={() => setCommentTarget(null)} className="px-3.5 py-2 bg-white border border-slate-300 text-slate-700 font-semibold rounded text-xs cursor-pointer">Cancel</button>
                <button type="submit" disabled={commentSubmitting || commentUploading || !commentText.trim()} className="px-4 py-2 bg-slate-900 hover:bg-slate-800 disabled:opacity-50 text-white font-bold rounded text-xs cursor-pointer">
                  {commentSubmitting ? 'Saving...' : 'Save Comment'}
                </button>
              </div>
            </form>
          </div>
        )}
      </dialog>

      {/* ================= MODAL 7: UPLOAD RE-DISPATCH PHOTOS ================= */}
      <dialog
        ref={redispatchDialogRef}
        onCancel={(e) => {
          e.preventDefault();
          setRedispatchTarget(null);
        }}
        className="m-auto p-0 rounded-xl max-w-md w-[calc(100%-2rem)] overflow-hidden shadow-2xl border border-slate-200 bg-white"
      >
        {redispatchTarget && (
          <div className="max-h-[90dvh] flex flex-col">
            <div className="bg-purple-700 px-4 py-3 text-white flex items-center justify-between shrink-0">
              <h3 className="text-sm font-bold tracking-wide">
                Upload Re-Dispatch ({redispatchTarget.query.query_code || `MOD-QRY-${String(redispatchTarget.query.id).padStart(5, '0')}`})
              </h3>
              <button type="button" onClick={() => setRedispatchTarget(null)} className="text-white/80 hover:text-white font-bold cursor-pointer">✕</button>
            </div>
            <form onSubmit={handleRedispatchUploadSubmit} className="p-4 space-y-3 text-xs overflow-y-auto">
              {redispatchError && (
                <div className="bg-red-50 border border-red-200 text-red-700 rounded-md px-3 py-2 text-[11px] font-medium">
                  {redispatchError}
                </div>
              )}
              <StepMediaUploaderBox
                key={`rd-${redispatchTarget.query.id}-${redispatchModalNonce}`}
                authToken={authToken}
                designId={redispatchTarget.item.id}
                clientId={getNumericClientId(redispatchTarget.item)}
                step="redispatch"
                required={true}
                label="Upload Replacement Dispatch Photos / Videos"
                uploadedFiles={redispatchMedia}
                isUploading={redispatchUploading}
                onUploadingChange={setRedispatchUploading}
                onUploadedChange={setRedispatchMedia}
                onPreview={(url, fileName, kind) => setPreviewMedia({ url, fileName, kind })}
              />
              <div className="pt-2 flex justify-end gap-2 border-t border-slate-100">
                <button type="button" onClick={() => setRedispatchTarget(null)} className="px-3.5 py-2 bg-white border border-slate-300 text-slate-700 font-semibold rounded text-xs cursor-pointer">Cancel</button>
                <button type="submit" disabled={redispatchSubmitting || redispatchUploading || redispatchMedia.length === 0} className="px-4 py-2 bg-purple-600 hover:bg-purple-700 disabled:opacity-50 text-white font-bold rounded text-xs cursor-pointer">
                  {redispatchSubmitting ? 'Submitting...' : 'Create Re-Dispatch'}
                </button>
              </div>
            </form>
          </div>
        )}
      </dialog>
    </div>
  );
};
