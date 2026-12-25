import React, { useState, useEffect } from 'react';
import {
  FileText,
  PlusCircle,
  Loader2,
  Calendar,
  User,
  ChevronDown,
  ChevronUp,
  Package,
  Layers,
  Sparkles,
  Receipt,
  CheckCircle2,
  Clock,
  RotateCcw,
  ExternalLink,
} from 'lucide-react';
import { ClientProject, AppJobOrder } from '../../types';
import { fetchClientJobOrders } from '../../services/clientApi';

interface JobOrderSectionProps {
  client?: ClientProject;
  token?: string;
  showToast?: (msg: string) => void;
  onOpenCreateJobOrder: () => void;
}

export const JobOrderSection: React.FC<JobOrderSectionProps> = ({
  client,
  token = '',
  showToast,
  onOpenCreateJobOrder,
}) => {
  const [loading, setLoading] = useState<boolean>(false);
  const [jobOrders, setJobOrders] = useState<AppJobOrder[]>([]);
  const [expandedOrders, setExpandedOrders] = useState<Set<number>>(new Set());

  const targetClientId = client?.clientIdNum || client?.id || '';

  const loadJobOrders = async () => {
    if (!targetClientId) return;
    setLoading(true);
    try {
      const res = await fetchClientJobOrders(token, targetClientId);
      if (res && res.status) {
        setJobOrders(res.data || []);
      } else {
        setJobOrders([]);
      }
    } catch (e) {
      console.warn('Failed to load Job Orders in section:', e);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    if (client) {
      loadJobOrders();
    }
  }, [client, token]);

  const toggleExpand = (joId: number) => {
    setExpandedOrders((prev) => {
      const next = new Set(prev);
      if (next.has(joId)) next.delete(joId);
      else next.add(joId);
      return next;
    });
  };

  return (
    <div className="space-y-4 p-1">
      {/* Top Banner / Actions Bar */}
      <div className="bg-gradient-to-r from-orange-500 to-amber-500 rounded-2xl p-4 text-white shadow-md flex flex-wrap items-center justify-between gap-3">
        <div className="flex items-center space-x-3">
          <div className="w-10 h-10 rounded-xl bg-white/20 backdrop-blur-md flex items-center justify-center text-white">
            <FileText className="w-5 h-5" />
          </div>
          <div>
            <h2 className="font-bold text-base leading-tight">Job Orders</h2>
            <p className="text-xs text-orange-100 mt-0.5">
              {client ? `${client.name} (${client.id})` : 'All Client Orders'}
            </p>
          </div>
        </div>

        <div className="flex items-center space-x-2">
          <button
            onClick={loadJobOrders}
            disabled={loading}
            className="p-2 rounded-xl bg-white/10 hover:bg-white/20 text-white transition-colors text-xs font-semibold flex items-center space-x-1"
            title="Refresh Orders"
          >
            <RotateCcw className={`w-4 h-4 ${loading ? 'animate-spin' : ''}`} />
          </button>

          <button
            onClick={onOpenCreateJobOrder}
            className="px-3.5 py-2 rounded-xl bg-white text-orange-600 font-bold text-xs shadow-md hover:bg-orange-50 active:scale-95 transition-all flex items-center space-x-1.5"
          >
            <PlusCircle className="w-4 h-4" />
            <span>+ Create Job Order</span>
          </button>
        </div>
      </div>

      {/* Orders List */}
      {loading ? (
        <div className="py-16 text-center text-slate-500 flex flex-col items-center justify-center space-y-2">
          <Loader2 className="w-8 h-8 animate-spin text-orange-500" />
          <p className="text-xs font-medium">Loading Job Orders...</p>
        </div>
      ) : jobOrders.length === 0 ? (
        <div className="py-12 px-4 text-center bg-white rounded-2xl border border-dashed border-slate-200 shadow-sm space-y-3">
          <div className="w-12 h-12 rounded-2xl bg-orange-50 text-orange-500 flex items-center justify-center mx-auto">
            <Package className="w-6 h-6" />
          </div>
          <div>
            <h3 className="font-bold text-sm text-slate-800">No Job Orders Yet</h3>
            <p className="text-xs text-slate-500 max-w-sm mx-auto mt-1">
              Create a Job Order by selecting items from the latest client BOQ.
            </p>
          </div>
          <button
            onClick={onOpenCreateJobOrder}
            className="px-4 py-2 bg-gradient-to-r from-orange-500 to-amber-500 text-white font-bold text-xs rounded-xl shadow-md shadow-orange-500/20 hover:from-orange-600 hover:to-amber-600 active:scale-95 transition-all inline-flex items-center space-x-1.5"
          >
            <PlusCircle className="w-4 h-4" />
            <span>Create First Job Order</span>
          </button>
        </div>
      ) : (
        <div className="space-y-3">
          {jobOrders.map((order) => {
            const isExpanded = expandedOrders.has(order.job_order_id);
            const isUnassigned = !order.vendor_name || order.vendor_name.toLowerCase() === 'unassigned';

            return (
              <div
                key={order.job_order_id}
                className="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden hover:shadow-md transition-shadow"
              >
                {/* Order Header Card */}
                <div className="p-4 space-y-3">
                  <div className="flex flex-wrap items-start justify-between gap-2">
                    <div>
                      <div className="flex items-center space-x-2">
                        <span className="font-bold text-sm text-slate-900 tracking-tight">
                          {order.job_order_no}
                        </span>
                        <span
                          className={`text-[10px] font-bold px-2 py-0.5 rounded-full capitalize ${
                            order.status === 'completed' || order.status === 'approved'
                              ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                              : 'bg-amber-50 text-amber-700 border border-amber-200'
                          }`}
                        >
                          {order.status}
                        </span>
                      </div>
                      {order.order_title && (
                        <p className="text-xs font-semibold text-slate-600 mt-0.5">
                          {order.order_title}
                        </p>
                      )}
                    </div>

                    <div className="text-right">
                      <span className="font-extrabold text-sm text-slate-900 block">
                        ₹ {order.total_amount.toLocaleString('en-IN')}
                      </span>
                      <span className="text-[10px] text-slate-400 block">
                        {order.total_items} {order.total_items === 1 ? 'item' : 'items'}
                      </span>
                    </div>
                  </div>

                  {/* Vendor & Metadata Row */}
                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-2 text-[11px] pt-2 border-t border-slate-100">
                    {/* Vendor */}
                    <div className="flex items-center space-x-1.5 text-slate-600">
                      <User className="w-3.5 h-3.5 text-slate-400 shrink-0" />
                      <span className="font-medium">Vendor:</span>
                      {isUnassigned ? (
                        <span className="bg-slate-100 text-slate-500 font-semibold px-2 py-0.5 rounded text-[10px]">
                          Unassigned (Set in Web CRM)
                        </span>
                      ) : (
                        <span className="font-bold text-slate-900">
                          {order.vendor_name}
                          {order.vendor_phone && ` (${order.vendor_phone})`}
                        </span>
                      )}
                    </div>

                    {/* Date & Proposal */}
                    <div className="flex items-center space-x-1.5 text-slate-600 sm:justify-end">
                      <Calendar className="w-3.5 h-3.5 text-slate-400 shrink-0" />
                      <span>{order.order_date || 'N/A'}</span>
                      {order.proposal_ref_no && (
                        <span className="text-slate-400">| Quote: {order.proposal_ref_no}</span>
                      )}
                    </div>
                  </div>

                  {/* Invoices & Expand Controls */}
                  <div className="flex items-center justify-between pt-1 text-xs">
                    <div className="flex items-center space-x-2">
                      {order.invoices_count && order.invoices_count > 0 ? (
                        <span className="inline-flex items-center space-x-1 text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">
                          <Receipt className="w-3 h-3 text-emerald-600" />
                          <span>{order.invoices_count} Invoices</span>
                        </span>
                      ) : null}
                    </div>

                    <button
                      onClick={() => toggleExpand(order.job_order_id)}
                      className="text-xs font-semibold text-orange-600 hover:text-orange-700 flex items-center space-x-1"
                    >
                      <span>{isExpanded ? 'Hide Items' : `View Items (${order.items?.length || order.total_items})`}</span>
                      {isExpanded ? <ChevronUp className="w-3.5 h-3.5" /> : <ChevronDown className="w-3.5 h-3.5" />}
                    </button>
                  </div>
                </div>

                {/* Expanded Items Table */}
                {isExpanded && (
                  <div className="bg-slate-50/70 border-t border-slate-200 p-3 sm:p-4 space-y-2">
                    <h4 className="text-xs font-bold text-slate-700 uppercase tracking-wider">
                      Ordered Items List
                    </h4>
                    {!order.items || order.items.length === 0 ? (
                      <p className="text-xs text-slate-400 italic">No item details available.</p>
                    ) : (
                      <div className="space-y-2">
                        {order.items.map((it, idx) => (
                          <div
                            key={it.job_order_item_id || idx}
                            className="bg-white p-2.5 rounded-xl border border-slate-200/80 text-xs flex items-start justify-between gap-3 shadow-xs"
                          >
                            <div className="min-w-0">
                              <div className="flex items-center space-x-2">
                                <span className="font-bold text-slate-900">{it.item_name}</span>
                                {it.location_name && (
                                  <span className="text-[10px] bg-slate-100 text-slate-600 px-1.5 py-0.2 rounded font-medium">
                                    {it.location_name}
                                  </span>
                                )}
                              </div>
                              {it.description && (
                                <p className="text-[11px] text-slate-500 mt-0.5 line-clamp-1">
                                  {it.description}
                                </p>
                              )}
                              <div className="text-[10px] text-slate-400 mt-1">
                                Qty: <strong className="text-slate-700">{it.qty} {it.unit_type}</strong>
                                {it.rate > 0 && ` @ ₹${it.rate}`}
                              </div>
                            </div>

                            <div className="text-right shrink-0">
                              <span className="font-bold text-slate-800">
                                ₹ {Number(it.total_amount).toLocaleString('en-IN')}
                              </span>
                            </div>
                          </div>
                        ))}
                      </div>
                    )}
                  </div>
                )}
              </div>
            );
          })}
        </div>
      )}
    </div>
  );
};
