import React, { useState, useEffect, useMemo } from 'react';
import {
  X,
  FileText,
  Search,
  CheckSquare,
  Square,
  Lock,
  PlusCircle,
  Loader2,
  AlertCircle,
  Package,
  Layers,
  Sparkles,
  Info,
} from 'lucide-react';
import { ClientProject, BoqItemForJobOrder, LatestBoqForJobOrderResponse } from '../../types';
import { fetchLatestBoqForJobOrder, createJobOrderFromApp } from '../../services/clientApi';

interface CreateJobOrderModalProps {
  isOpen: boolean;
  onClose: () => void;
  client?: ClientProject;
  authToken?: string;
  onSuccess: (jobOrderNo: string) => void;
  showToast: (msg: string) => void;
}

export const CreateJobOrderModal: React.FC<CreateJobOrderModalProps> = ({
  isOpen,
  onClose,
  client,
  authToken = '',
  onSuccess,
  showToast,
}) => {
  const [loading, setLoading] = useState<boolean>(false);
  const [submitting, setSubmitting] = useState<boolean>(false);
  const [boqData, setBoqData] = useState<LatestBoqForJobOrderResponse | null>(null);
  const [selectedItemIds, setSelectedItemIds] = useState<Set<number>>(new Set());
  const [searchTerm, setSearchTerm] = useState<string>('');
  const [orderTitle, setOrderTitle] = useState<string>('');
  const [notes, setNotes] = useState<string>('');

  const targetClientId = useMemo(() => {
    if (!client) return '';
    return client.clientIdNum || client.id || '';
  }, [client]);

  useEffect(() => {
    if (!isOpen || !targetClientId) return;

    setLoading(true);
    setSelectedItemIds(new Set());
    setSearchTerm('');
    setOrderTitle('');
    setNotes('');

    fetchLatestBoqForJobOrder(authToken, targetClientId)
      .then((res) => {
        if (res && res.status) {
          setBoqData(res);
          // Optional: Pre-select items that are NOT fully ordered yet
          const initialSelected = new Set<number>();
          (res.items || []).forEach((item) => {
            if (!item.is_fully_ordered) {
              initialSelected.add(item.proposal_item_id);
            }
          });
          setSelectedItemIds(initialSelected);
        } else {
          setBoqData(null);
          showToast(res?.message || 'Could not load latest BOQ for this client.');
        }
      })
      .catch((err) => {
        console.error('Failed to load BOQ items for Job Order:', err);
        showToast('Error loading latest BOQ.');
      })
      .finally(() => setLoading(false));
  }, [isOpen, targetClientId, authToken]);

  const allItems = boqData?.items || [];

  const filteredItems = useMemo(() => {
    if (!searchTerm.trim()) return allItems;
    const term = searchTerm.toLowerCase();
    return allItems.filter(
      (item) =>
        item.item_name.toLowerCase().includes(term) ||
        (item.location_name && item.location_name.toLowerCase().includes(term)) ||
        (item.description && item.description.toLowerCase().includes(term))
    );
  }, [allItems, searchTerm]);

  const toggleItem = (piId: number) => {
    setSelectedItemIds((prev) => {
      const next = new Set(prev);
      if (next.has(piId)) {
        next.delete(piId);
      } else {
        next.add(piId);
      }
      return next;
    });
  };

  const handleSelectAll = () => {
    if (selectedItemIds.size === filteredItems.length) {
      setSelectedItemIds(new Set());
    } else {
      const allIds = new Set<number>(filteredItems.map((i) => i.proposal_item_id));
      setSelectedItemIds(allIds);
    }
  };

  // Compute selected stats
  const selectedStats = useMemo(() => {
    let count = 0;
    let totalAmt = 0;
    allItems.forEach((i) => {
      if (selectedItemIds.has(i.proposal_item_id)) {
        count++;
        totalAmt += i.total_amount || i.boq_qty * (i.rate || 0);
      }
    });
    return { count, totalAmt };
  }, [allItems, selectedItemIds]);

  const handleSubmit = async () => {
    if (!boqData?.proposal?.id) {
      showToast('No active proposal found.');
      return;
    }
    if (selectedItemIds.size === 0) {
      showToast('Please select at least one item from the BOQ.');
      return;
    }

    setSubmitting(true);
    try {
      const res = await createJobOrderFromApp(authToken, {
        client_id: targetClientId,
        proposal_id: boqData.proposal.id,
        selected_item_ids: Array.from(selectedItemIds),
        order_title: orderTitle.trim() || undefined,
        notes: notes.trim() || undefined,
      });

      if (res && res.status) {
        showToast(res.message || 'Job Order created successfully!');
        onSuccess(res.job_order_no || 'Created');
        onClose();
      } else {
        showToast(res?.message || 'Failed to create Job Order.');
      }
    } catch (e: any) {
      console.error('Create Job Order error:', e);
      showToast(e?.message || 'Network error while creating Job Order.');
    } finally {
      setSubmitting(false);
    }
  };

  if (!isOpen) return null;

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-sm animate-in fade-in duration-200">
      <div className="bg-white w-full max-w-2xl rounded-2xl shadow-2xl flex flex-col max-h-[92vh] overflow-hidden border border-slate-100">
        {/* Header */}
        <div className="px-5 py-4 bg-gradient-to-r from-orange-500 via-amber-500 to-orange-600 text-white flex items-center justify-between shadow-sm">
          <div className="flex items-center space-x-3">
            <div className="w-10 h-10 rounded-xl bg-white/20 backdrop-blur-md flex items-center justify-center text-white shadow-inner">
              <FileText className="w-5 h-5" />
            </div>
            <div>
              <h3 className="font-bold text-base leading-tight">Create Job Order</h3>
              <p className="text-xs text-orange-100 flex items-center gap-1.5 mt-0.5">
                <span>{client?.name || 'Client'}</span>
                {client?.id && <span className="bg-white/20 px-1.5 py-0.2 rounded text-[10px]">{client.id}</span>}
              </p>
            </div>
          </div>
          <button
            onClick={onClose}
            className="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition-colors"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        {/* Content Body */}
        <div className="flex-1 overflow-y-auto p-4 sm:p-5 space-y-4">
          {loading ? (
            <div className="py-16 text-center text-slate-500 flex flex-col items-center justify-center space-y-3">
              <Loader2 className="w-8 h-8 animate-spin text-orange-500" />
              <p className="text-sm font-medium">Fetching latest BOQ items...</p>
            </div>
          ) : !boqData?.proposal ? (
            <div className="py-12 text-center text-slate-500 flex flex-col items-center justify-center space-y-3">
              <AlertCircle className="w-10 h-10 text-amber-500" />
              <p className="text-sm font-semibold text-slate-700">No BOQ Found for this Client</p>
              <p className="text-xs text-slate-500 max-w-sm">
                A quotation / BOQ must be created in the CRM before generating a Job Order.
              </p>
            </div>
          ) : (
            <>
              {/* Proposal Info Banner */}
              <div className="bg-orange-50/80 border border-orange-200/80 rounded-xl p-3.5 space-y-2">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div className="flex items-center space-x-2">
                    <span className="text-[11px] font-bold uppercase tracking-wider text-orange-700 bg-orange-100 px-2 py-0.5 rounded">
                      Latest BOQ
                    </span>
                    <span className="text-xs font-semibold text-slate-800">
                      {boqData.proposal.ref_no}
                    </span>
                  </div>
                  {boqData.next_job_order_no && (
                    <span className="text-xs font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded-full">
                      Next JO: {boqData.next_job_order_no}
                    </span>
                  )}
                </div>

                <div className="flex items-start space-x-2 text-[11px] text-slate-600 bg-white/70 p-2 rounded-lg border border-orange-100">
                  <Info className="w-4 h-4 text-orange-500 shrink-0 mt-0.5" />
                  <span>
                    Select items from the latest BOQ. <strong>Quantities are locked to the BOQ</strong> and vendor assignment is managed via the CRM portal.
                  </span>
                </div>
              </div>

              {/* Search & Select All Bar */}
              <div className="flex items-center justify-between gap-2 pt-1">
                <div className="relative flex-1">
                  <Search className="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                  <input
                    type="text"
                    value={searchTerm}
                    onChange={(e) => setSearchTerm(e.target.value)}
                    placeholder="Search BOQ items or rooms..."
                    className="w-full pl-9 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500"
                  />
                  {searchTerm && (
                    <button
                      onClick={() => setSearchTerm('')}
                      className="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
                    >
                      <X className="w-3.5 h-3.5" />
                    </button>
                  )}
                </div>

                <button
                  type="button"
                  onClick={handleSelectAll}
                  className="px-3 py-2 text-xs font-semibold text-orange-700 bg-orange-50 hover:bg-orange-100 border border-orange-200 rounded-xl flex items-center space-x-1.5 transition-colors whitespace-nowrap"
                >
                  {selectedItemIds.size === filteredItems.length && filteredItems.length > 0 ? (
                    <>
                      <Square className="w-3.5 h-3.5 text-orange-600" />
                      <span>Deselect All</span>
                    </>
                  ) : (
                    <>
                      <CheckSquare className="w-3.5 h-3.5 text-orange-600" />
                      <span>Select All ({filteredItems.length})</span>
                    </>
                  )}
                </button>
              </div>

              {/* Items List */}
              <div className="space-y-2 max-h-[380px] overflow-y-auto pr-1">
                {filteredItems.length === 0 ? (
                  <div className="py-8 text-center text-xs text-slate-400 bg-slate-50 rounded-xl border border-dashed border-slate-200">
                    No matching BOQ items found.
                  </div>
                ) : (
                  filteredItems.map((item) => {
                    const isSelected = selectedItemIds.has(item.proposal_item_id);
                    return (
                      <div
                        key={item.proposal_item_id}
                        onClick={() => toggleItem(item.proposal_item_id)}
                        className={`p-3 rounded-xl border transition-all cursor-pointer select-none flex items-start space-x-3 ${
                          isSelected
                            ? 'bg-orange-50/50 border-orange-300 shadow-sm ring-1 ring-orange-400/30'
                            : 'bg-white border-slate-200/90 hover:border-slate-300 hover:bg-slate-50/50'
                        }`}
                      >
                        {/* Checkbox */}
                        <div className="pt-0.5 shrink-0">
                          <input
                            type="checkbox"
                            checked={isSelected}
                            onChange={() => {}} // Controlled by container click
                            className="w-4 h-4 rounded text-orange-600 border-slate-300 focus:ring-orange-500 cursor-pointer pointer-events-none"
                          />
                        </div>

                        {/* Item Details */}
                        <div className="flex-1 min-w-0">
                          <div className="flex items-start justify-between gap-2">
                            <div>
                              <h4 className="text-xs font-bold text-slate-900 leading-snug">
                                {item.item_name}
                              </h4>
                              {item.location_name && (
                                <span className="inline-block mt-0.5 text-[10px] font-semibold text-slate-500 bg-slate-100 border border-slate-200 px-2 py-0.5 rounded-md">
                                  {item.location_name}
                                </span>
                              )}
                            </div>

                            {/* Amount Preview */}
                            <div className="text-right shrink-0">
                              <span className="text-xs font-bold text-slate-900 block">
                                ₹ {(item.total_amount || item.boq_qty * (item.rate || 0)).toLocaleString('en-IN')}
                              </span>
                              {item.rate > 0 && (
                                <span className="text-[10px] text-slate-400 block">
                                  @ ₹{item.rate} / {item.unit_type}
                                </span>
                              )}
                            </div>
                          </div>

                          {item.description && (
                            <p className="text-[11px] text-slate-500 mt-1 line-clamp-2 leading-relaxed">
                              {item.description}
                            </p>
                          )}

                          {/* Quantities & Status row */}
                          <div className="flex flex-wrap items-center gap-2 mt-2 pt-1.5 border-t border-slate-100 text-[10px]">
                            {/* BOQ Qty (Locked) */}
                            <span className="inline-flex items-center space-x-1 font-semibold text-slate-700 bg-slate-100 px-2 py-0.5 rounded">
                              <Lock className="w-2.5 h-2.5 text-slate-400" />
                              <span>BOQ Qty: {item.boq_qty} {item.unit_type}</span>
                            </span>

                            {/* Already Ordered Badge */}
                            {item.ordered_qty > 0 && (
                              <span
                                className={`px-2 py-0.5 rounded font-medium ${
                                  item.is_fully_ordered
                                    ? 'bg-amber-100 text-amber-800'
                                    : 'bg-blue-50 text-blue-700'
                                }`}
                              >
                                Prev Ordered: {item.ordered_qty} {item.unit_type}
                                {!item.is_fully_ordered && ` (Rem: ${item.remaining_qty})`}
                              </span>
                            )}

                            {item.is_fully_ordered && (
                              <span className="text-amber-700 font-semibold">
                                (Additional Order)
                              </span>
                            )}
                          </div>
                        </div>
                      </div>
                    );
                  })
                )}
              </div>

              {/* Optional Fields (Title & Notes) */}
              <div className="pt-2 border-t border-slate-100 space-y-2.5">
                <div>
                  <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                    Order Title / Scope (Optional)
                  </label>
                  <input
                    type="text"
                    value={orderTitle}
                    onChange={(e) => setOrderTitle(e.target.value)}
                    placeholder={`e.g. Civil & Carpentry Phase 1 - ${client?.name || ''}`}
                    className="w-full px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:ring-1 focus:ring-orange-500 focus:border-orange-500"
                  />
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                    Notes / Site Instructions (Optional)
                  </label>
                  <textarea
                    rows={2}
                    value={notes}
                    onChange={(e) => setNotes(e.target.value)}
                    placeholder="Add any specific instructions for production/site..."
                    className="w-full px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:ring-1 focus:ring-orange-500 focus:border-orange-500 resize-none"
                  />
                </div>
              </div>
            </>
          )}
        </div>

        {/* Sticky Bottom Summary & Action Footer */}
        {boqData?.proposal && (
          <div className="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-3 shadow-inner">
            <div>
              <span className="text-xs font-bold text-slate-900 block">
                {selectedStats.count} {selectedStats.count === 1 ? 'item' : 'items'} selected
              </span>
              <span className="text-[11px] text-slate-500 font-medium">
                Total: <strong className="text-orange-600 font-bold">₹ {selectedStats.totalAmt.toLocaleString('en-IN')}</strong>
              </span>
            </div>

            <div className="flex items-center space-x-2">
              <button
                type="button"
                onClick={onClose}
                disabled={submitting}
                className="px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-800 hover:bg-slate-200/60 rounded-xl transition-colors"
              >
                Cancel
              </button>
              <button
                type="button"
                onClick={handleSubmit}
                disabled={submitting || selectedStats.count === 0}
                className={`px-5 py-2 text-xs font-bold rounded-xl shadow-md flex items-center space-x-1.5 transition-all ${
                  submitting || selectedStats.count === 0
                    ? 'bg-slate-200 text-slate-400 cursor-not-allowed shadow-none'
                    : 'bg-gradient-to-r from-orange-500 to-amber-500 text-white hover:from-orange-600 hover:to-amber-600 active:scale-95 shadow-orange-500/25'
                }`}
              >
                {submitting ? (
                  <>
                    <Loader2 className="w-4 h-4 animate-spin" />
                    <span>Creating...</span>
                  </>
                ) : (
                  <>
                    <PlusCircle className="w-4 h-4" />
                    <span>Create Job Order</span>
                  </>
                )}
              </button>
            </div>
          </div>
        )}
      </div>
    </div>
  );
};
