import React, { useState, useEffect, useMemo } from 'react';
import {
  FileText,
  Search,
  Filter,
  RotateCcw,
  PlusCircle,
  Building2,
  Truck,
  Calendar,
  CheckCircle2,
  Clock,
  XCircle,
  ChevronDown,
  ChevronUp,
  Receipt,
  Layers,
  Sparkles,
  ExternalLink,
  Loader2,
  AlertCircle,
  User,
  Hash,
} from 'lucide-react';
import {
  AppJobOrder,
  ClientProject,
  JobOrderVendorOption,
  JobOrderClientOption,
  JobOrderKpi,
} from '../../types';
import { fetchClientJobOrders } from '../../services/clientApi';

interface AllJobOrdersSectionProps {
  token?: string;
  clients?: ClientProject[];
  selectedClient?: ClientProject | null;
  showToast?: (msg: string) => void;
  onOpenCreateJobOrder: () => void;
  onSelectClient?: (client: ClientProject) => void;
}

export const AllJobOrdersSection: React.FC<AllJobOrdersSectionProps> = ({
  token = '',
  clients = [],
  selectedClient,
  showToast,
  onOpenCreateJobOrder,
  onSelectClient,
}) => {
  const [loading, setLoading] = useState<boolean>(false);
  const [orders, setOrders] = useState<AppJobOrder[]>([]);
  const [kpi, setKpi] = useState<JobOrderKpi | null>(null);
  const [vendorsList, setVendorsList] = useState<JobOrderVendorOption[]>([]);
  const [clientsList, setClientsList] = useState<JobOrderClientOption[]>([]);

  // Filter States
  const [clientFilter, setClientFilter] = useState<string>('all');
  const [vendorFilter, setVendorFilter] = useState<string>('all');
  const [statusFilter, setStatusFilter] = useState<string>('all');
  const [searchTerm, setSearchTerm] = useState<string>('');

  // Expanded items state
  const [expandedOrders, setExpandedOrders] = useState<Set<number>>(new Set());

  // Load orders from API
  const loadOrders = async () => {
    setLoading(true);
    try {
      const res = await fetchClientJobOrders(token, {
        clientId: clientFilter !== 'all' ? clientFilter : undefined,
        vendorId: vendorFilter !== 'all' ? vendorFilter : undefined,
        status: statusFilter !== 'all' ? statusFilter : undefined,
        search: searchTerm.trim() || undefined,
      });

      if (res && res.status) {
        setOrders(res.data || []);
        if (res.kpi) setKpi(res.kpi);
        if (res.vendors && res.vendors.length > 0) setVendorsList(res.vendors);
        if (res.clients && res.clients.length > 0) setClientsList(res.clients);
      } else {
        setOrders([]);
      }
    } catch (e) {
      console.warn('Failed to load all job orders:', e);
      if (showToast) showToast('Failed to load Job Orders');
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadOrders();
  }, [clientFilter, vendorFilter, statusFilter, token]);

  // Client-side search filtering fallback / refinement
  const filteredOrders = useMemo(() => {
    if (!searchTerm.trim()) return orders;
    const term = searchTerm.toLowerCase();
    return orders.filter((o) => {
      const matchNo = o.job_order_no?.toLowerCase().includes(term);
      const matchClientName = o.client_name?.toLowerCase().includes(term);
      const matchClientSr = o.client_sr_id?.toLowerCase().includes(term);
      const matchVendor = o.vendor_name?.toLowerCase().includes(term);
      const matchProposal = o.proposal_ref_no?.toLowerCase().includes(term);
      const matchItem = o.items?.some((it) => it.item_name?.toLowerCase().includes(term));
      return matchNo || matchClientName || matchClientSr || matchVendor || matchProposal || matchItem;
    });
  }, [orders, searchTerm]);

  const toggleExpand = (joId: number) => {
    setExpandedOrders((prev) => {
      const next = new Set(prev);
      if (next.has(joId)) next.delete(joId);
      else next.add(joId);
      return next;
    });
  };

  const resetFilters = () => {
    setClientFilter('all');
    setVendorFilter('all');
    setStatusFilter('all');
    setSearchTerm('');
  };

  const isFilterActive =
    clientFilter !== 'all' || vendorFilter !== 'all' || statusFilter !== 'all' || searchTerm.trim() !== '';

  return (
    <div className="space-y-4">
      {/* 1. Header Banner */}
      <div className="bg-gradient-to-r from-orange-600 via-amber-600 to-amber-500 rounded-2xl p-4 text-white shadow-md flex flex-wrap items-center justify-between gap-3">
        <div className="flex items-center space-x-3">
          <div className="w-11 h-11 rounded-xl bg-white/20 backdrop-blur-md flex items-center justify-center text-white shadow-inner">
            <FileText className="w-6 h-6" />
          </div>
          <div>
            <h1 className="font-bold text-lg leading-tight flex items-center gap-2">
              <span>All Job Orders</span>
              <span className="text-xs px-2 py-0.5 rounded-full bg-white/20 text-white font-semibold">
                {filteredOrders.length} Orders
              </span>
            </h1>
            <p className="text-xs text-orange-100 mt-0.5">
              Client &amp; Vendor wise directory and work order slips
            </p>
          </div>
        </div>

        <div className="flex items-center space-x-2">
          <button
            onClick={loadOrders}
            disabled={loading}
            className="p-2 rounded-xl bg-white/10 hover:bg-white/20 text-white transition-colors text-xs font-semibold flex items-center space-x-1 cursor-pointer"
            title="Refresh All Orders"
          >
            <RotateCcw className={`w-4 h-4 ${loading ? 'animate-spin' : ''}`} />
          </button>

          <button
            onClick={onOpenCreateJobOrder}
            className="px-3.5 py-2 rounded-xl bg-white text-orange-700 hover:bg-orange-50 font-bold text-xs flex items-center space-x-1.5 shadow-sm transition-transform active:scale-95 cursor-pointer"
          >
            <PlusCircle className="w-4 h-4" />
            <span>Create Job Order</span>
          </button>
        </div>
      </div>

      {/* 2. KPI Summary Cards */}
      <div className="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
        <div className="bg-white rounded-xl p-3 border border-zinc-200/80 shadow-2xs">
          <div className="flex items-center justify-between text-zinc-400 text-xs mb-1">
            <span className="font-semibold">Total Orders</span>
            <FileText className="w-4 h-4 text-orange-500" />
          </div>
          <div className="text-xl font-bold text-zinc-900">{kpi?.total_orders ?? filteredOrders.length}</div>
          <div className="text-[10px] text-zinc-500 mt-0.5">All generated orders</div>
        </div>

        <div className="bg-white rounded-xl p-3 border border-zinc-200/80 shadow-2xs">
          <div className="flex items-center justify-between text-zinc-400 text-xs mb-1">
            <span className="font-semibold">Total Value</span>
            <span className="text-emerald-600 font-bold text-xs">₹</span>
          </div>
          <div className="text-base font-bold text-zinc-900 truncate">
            ₹{' '}
            {(kpi?.total_amount ?? filteredOrders.reduce((acc, o) => acc + (o.total_amount || 0), 0)).toLocaleString(
              'en-IN',
              { maximumFractionDigits: 0 }
            )}
          </div>
          <div className="text-[10px] text-zinc-500 mt-0.5">Order sum amount</div>
        </div>

        <div className="bg-white rounded-xl p-3 border border-zinc-200/80 shadow-2xs">
          <div className="flex items-center justify-between text-zinc-400 text-xs mb-1">
            <span className="font-semibold">Pending</span>
            <Clock className="w-4 h-4 text-amber-500" />
          </div>
          <div className="text-xl font-bold text-amber-600">
            {kpi?.pending_orders ?? filteredOrders.filter((o) => o.status === 'pending').length}
          </div>
          <div className="text-[10px] text-zinc-500 mt-0.5">In Progress</div>
        </div>

        <div className="bg-white rounded-xl p-3 border border-zinc-200/80 shadow-2xs">
          <div className="flex items-center justify-between text-zinc-400 text-xs mb-1">
            <span className="font-semibold">Vendors</span>
            <Truck className="w-4 h-4 text-indigo-500" />
          </div>
          <div className="text-xl font-bold text-indigo-600">
            {kpi?.distinct_vendors ?? vendorsList.length}
          </div>
          <div className="text-[10px] text-zinc-500 mt-0.5">Active Partners</div>
        </div>
      </div>

      {/* 3. Filter Controls Box */}
      <div className="bg-white rounded-2xl p-3.5 border border-zinc-200 shadow-sm space-y-3">
        <div className="flex items-center justify-between">
          <div className="flex items-center space-x-1.5 text-xs font-bold text-zinc-800">
            <Filter className="w-4 h-4 text-orange-600" />
            <span>Filters &amp; Search</span>
          </div>
          {isFilterActive && (
            <button
              onClick={resetFilters}
              className="text-[11px] font-semibold text-orange-600 hover:text-orange-700 underline cursor-pointer"
            >
              Reset Filters
            </button>
          )}
        </div>

        {/* Search Bar */}
        <div className="relative">
          <Search className="w-4 h-4 text-zinc-400 absolute left-3 top-1/2 -translate-y-1/2" />
          <input
            type="text"
            value={searchTerm}
            onChange={(e) => setSearchTerm(e.target.value)}
            placeholder="Search by JO #, Client, Vendor, Item name..."
            className="w-full pl-9 pr-4 py-2 bg-zinc-50 border border-zinc-200 rounded-xl text-xs text-zinc-800 placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-orange-400 focus:bg-white transition-all"
          />
          {searchTerm && (
            <button
              onClick={() => setSearchTerm('')}
              className="absolute right-3 top-1/2 -translate-y-1/2 text-zinc-400 hover:text-zinc-600 text-xs"
            >
              ×
            </button>
          )}
        </div>

        {/* Dropdown Filters Grid */}
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
          {/* Client Filter */}
          <div>
            <label className="text-[11px] font-semibold text-zinc-600 block mb-1 flex items-center space-x-1">
              <User className="w-3.5 h-3.5 text-zinc-400" />
              <span>Filter by Client</span>
            </label>
            <select
              value={clientFilter}
              onChange={(e) => setClientFilter(e.target.value)}
              className="w-full px-3 py-2 bg-zinc-50 border border-zinc-200 rounded-xl text-xs text-zinc-800 font-medium focus:outline-none focus:ring-2 focus:ring-orange-400 focus:bg-white"
            >
              <option value="all">-- All Clients --</option>
              {clientsList.length > 0 ? (
                clientsList.map((c) => (
                  <option key={c.id} value={c.client_sr_id || c.id}>
                    {c.client_sr_id} — {c.name}
                  </option>
                ))
              ) : (
                clients.map((c) => (
                  <option key={c.id} value={c.id}>
                    {c.id} — {c.name}
                  </option>
                ))
              )}
            </select>
          </div>

          {/* Vendor Filter */}
          <div>
            <label className="text-[11px] font-semibold text-zinc-600 block mb-1 flex items-center space-x-1">
              <Truck className="w-3.5 h-3.5 text-zinc-400" />
              <span>Filter by Vendor</span>
            </label>
            <select
              value={vendorFilter}
              onChange={(e) => setVendorFilter(e.target.value)}
              className="w-full px-3 py-2 bg-zinc-50 border border-zinc-200 rounded-xl text-xs text-zinc-800 font-medium focus:outline-none focus:ring-2 focus:ring-orange-400 focus:bg-white"
            >
              <option value="all">-- All Vendors --</option>
              <option value="0">Unassigned (No Vendor)</option>
              {vendorsList.map((v) => (
                <option key={v.id} value={v.id}>
                  {v.name} {v.phone ? `(${v.phone})` : ''}
                </option>
              ))}
            </select>
          </div>
        </div>

        {/* Status Filter Pills */}
        <div className="flex items-center space-x-1.5 pt-1 overflow-x-auto no-scrollbar">
          <span className="text-[11px] font-semibold text-zinc-500 mr-1 shrink-0">Status:</span>
          {(['all', 'pending', 'completed', 'cancelled'] as const).map((st) => (
            <button
              key={st}
              onClick={() => setStatusFilter(st)}
              className={`px-3 py-1 rounded-full text-xs font-semibold capitalize shrink-0 transition-colors cursor-pointer ${
                statusFilter === st
                  ? 'bg-orange-600 text-white shadow-xs'
                  : 'bg-zinc-100 hover:bg-zinc-200 text-zinc-700'
              }`}
            >
              {st}
            </button>
          ))}
        </div>
      </div>

      {/* 4. Orders List Display */}
      {loading ? (
        <div className="py-12 text-center space-y-2 bg-white rounded-2xl border border-zinc-200">
          <Loader2 className="w-7 h-7 text-orange-500 animate-spin mx-auto" />
          <p className="text-xs font-semibold text-zinc-500">Loading Job Orders directory...</p>
        </div>
      ) : filteredOrders.length === 0 ? (
        <div className="bg-white rounded-2xl p-8 border border-zinc-200 text-center space-y-3">
          <div className="w-12 h-12 rounded-full bg-orange-50 text-orange-500 flex items-center justify-center mx-auto">
            <AlertCircle className="w-6 h-6" />
          </div>
          <div>
            <h3 className="font-bold text-sm text-zinc-900">No Job Orders Found</h3>
            <p className="text-xs text-zinc-500 mt-1 max-w-sm mx-auto">
              {isFilterActive
                ? 'No job orders matched your selected filters or search terms.'
                : 'No job orders have been created yet.'}
            </p>
          </div>
          {isFilterActive ? (
            <button
              onClick={resetFilters}
              className="px-4 py-2 bg-zinc-100 hover:bg-zinc-200 text-zinc-800 text-xs font-bold rounded-xl cursor-pointer"
            >
              Clear All Filters
            </button>
          ) : (
            <button
              onClick={onOpenCreateJobOrder}
              className="px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold rounded-xl cursor-pointer inline-flex items-center space-x-1.5"
            >
              <PlusCircle className="w-4 h-4" />
              <span>Create First Job Order</span>
            </button>
          )}
        </div>
      ) : (
        <div className="space-y-3">
          {filteredOrders.map((ord) => {
            const isExpanded = expandedOrders.has(ord.job_order_id);
            const isAdditional = ord.job_order_no?.includes('/A');
            const itemsCount = ord.total_items || ord.items?.length || 0;
            const amountFormatted = Number(ord.total_amount || 0).toLocaleString('en-IN', {
              minimumFractionDigits: 2,
              maximumFractionDigits: 2,
            });

            const printSlipUrl = `http://localhost/hc_interior_live/crm.hcinterior.in/admin/job_order/view_order/${ord.job_order_id}`;

            return (
              <div
                key={ord.job_order_id}
                className="bg-white rounded-2xl border border-zinc-200/90 shadow-2xs hover:shadow-sm transition-all overflow-hidden"
              >
                {/* Order Top Bar */}
                <div className="p-3.5 bg-zinc-50/70 border-b border-zinc-200 flex flex-wrap items-center justify-between gap-2">
                  <div className="flex items-center space-x-2">
                    <span className="font-mono text-xs font-black text-zinc-900 bg-white px-2.5 py-1 rounded-lg border border-zinc-200 shadow-2xs">
                      {ord.job_order_no}
                    </span>
                    {isAdditional ? (
                      <span className="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-700 border border-purple-200">
                        + Additional
                      </span>
                    ) : (
                      <span className="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                        Base Order
                      </span>
                    )}
                  </div>

                  <div className="flex items-center space-x-2">
                    {/* Status badge */}
                    <span
                      className={`px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider ${
                        ord.status === 'completed'
                          ? 'bg-emerald-100 text-emerald-800 border border-emerald-200'
                          : ord.status === 'cancelled'
                          ? 'bg-rose-100 text-rose-800 border border-rose-200'
                          : 'bg-amber-100 text-amber-800 border border-amber-200'
                      }`}
                    >
                      {ord.status || 'Pending'}
                    </span>
                  </div>
                </div>

                {/* Order Body Details Grid */}
                <div className="p-3.5 space-y-3">
                  <div className="grid grid-cols-2 gap-2 text-xs">
                    {/* Client Info */}
                    <div className="bg-zinc-50 rounded-xl p-2.5 border border-zinc-200/70">
                      <span className="text-[10px] text-zinc-400 font-semibold block uppercase">Client</span>
                      <div className="font-bold text-zinc-900 truncate mt-0.5">{ord.client_name || 'N/A'}</div>
                      <div className="text-[11px] font-mono font-semibold text-orange-600 mt-0.5">
                        {ord.client_sr_id || `ID: #${ord.client_id}`}
                      </div>
                    </div>

                    {/* Vendor Info */}
                    <div className="bg-zinc-50 rounded-xl p-2.5 border border-zinc-200/70">
                      <span className="text-[10px] text-zinc-400 font-semibold block uppercase">Vendor</span>
                      <div className="font-bold text-zinc-900 truncate mt-0.5">
                        {ord.vendor_name && ord.vendor_name !== 'Unassigned' ? (
                          ord.vendor_name
                        ) : (
                          <span className="text-amber-600 font-semibold">Unassigned</span>
                        )}
                      </div>
                      <div className="text-[11px] text-zinc-500 truncate mt-0.5">
                        {ord.vendor_phone || (ord.vendor_name === 'Unassigned' ? 'Assign in CRM' : '-')}
                      </div>
                    </div>
                  </div>

                  {/* Proposal & Dates */}
                  <div className="flex flex-wrap items-center justify-between text-[11px] text-zinc-500 pt-1 border-t border-zinc-100 gap-2">
                    <div className="flex items-center space-x-1.5 truncate">
                      <FileText className="w-3.5 h-3.5 text-zinc-400 shrink-0" />
                      <span className="font-mono text-zinc-700 truncate" title={ord.proposal_ref_no}>
                        {ord.proposal_ref_no || 'No Proposal Ref'}
                      </span>
                    </div>

                    <div className="flex items-center space-x-2 text-[11px]">
                      <span className="flex items-center space-x-1">
                        <Calendar className="w-3.5 h-3.5 text-zinc-400" />
                        <span>Order: {ord.order_date || '-'}</span>
                      </span>
                      {ord.delivery_date && (
                        <span className="text-zinc-400 font-normal">| Del: {ord.delivery_date}</span>
                      )}
                    </div>
                  </div>

                  {/* Financials & Invoices summary */}
                  <div className="bg-orange-50/50 rounded-xl p-2.5 border border-orange-100 flex items-center justify-between">
                    <div>
                      <span className="text-[10px] text-orange-800/80 font-bold uppercase block">Total Amount</span>
                      <span className="text-base font-black text-orange-950 font-mono">₹ {amountFormatted}</span>
                    </div>

                    <div className="flex items-center space-x-2">
                      <span className="px-2.5 py-1 rounded-lg text-xs font-bold bg-white text-orange-700 border border-orange-200 shadow-2xs">
                        {itemsCount} {itemsCount === 1 ? 'Item' : 'Items'}
                      </span>
                      {typeof ord.invoices_count !== 'undefined' && ord.invoices_count > 0 ? (
                        <span className="px-2 py-1 rounded-lg text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                          {ord.invoices_count} Inv
                        </span>
                      ) : null}
                    </div>
                  </div>

                  {/* Items Toggle Accordion */}
                  {ord.items && ord.items.length > 0 && (
                    <div>
                      <button
                        onClick={() => toggleExpand(ord.job_order_id)}
                        className="w-full flex items-center justify-between text-xs font-bold text-zinc-700 hover:text-orange-600 py-1.5 border-t border-zinc-100 transition-colors cursor-pointer"
                      >
                        <span className="flex items-center space-x-1.5">
                          <Layers className="w-3.5 h-3.5 text-orange-500" />
                          <span>
                            {isExpanded ? 'Hide' : 'View'} Ordered Items ({ord.items.length})
                          </span>
                        </span>
                        {isExpanded ? (
                          <ChevronUp className="w-4 h-4 text-zinc-400" />
                        ) : (
                          <ChevronDown className="w-4 h-4 text-zinc-400" />
                        )}
                      </button>

                      {isExpanded && (
                        <div className="space-y-1.5 pt-2 animate-in fade-in duration-150">
                          {ord.items.map((item, idx) => (
                            <div
                              key={item.job_order_item_id || idx}
                              className="bg-zinc-50 rounded-xl p-2.5 border border-zinc-200 text-xs space-y-1"
                            >
                              <div className="flex items-start justify-between gap-2">
                                <div className="font-bold text-zinc-900 flex items-center space-x-1.5">
                                  <span className="w-1.5 h-1.5 rounded-full bg-orange-500 shrink-0" />
                                  <span>{item.item_name}</span>
                                </div>
                                <span className="font-mono font-bold text-zinc-900 shrink-0">
                                  ₹ {Number(item.total_amount || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 })}
                                </span>
                              </div>

                              <div className="flex items-center justify-between text-[11px] text-zinc-500">
                                <span>
                                  Qty: <strong className="text-zinc-700">{item.qty} {item.unit_type}</strong>
                                  {item.rate ? ` @ ₹${item.rate}/${item.unit_type}` : ''}
                                </span>
                                {item.location_name && (
                                  <span className="px-1.5 py-0.5 rounded bg-zinc-200/70 text-zinc-700 text-[10px] font-semibold">
                                    {item.location_name}
                                  </span>
                                )}
                              </div>

                              {(item.jo_description || item.description) && (
                                <p className="text-[10px] text-zinc-500 leading-relaxed border-t border-zinc-200/60 pt-1 line-clamp-2">
                                  {item.jo_description || item.description}
                                </p>
                              )}
                            </div>
                          ))}
                        </div>
                      )}
                    </div>
                  )}

                  {/* Actions Bar */}
                  <div className="flex items-center justify-end space-x-2 pt-2 border-t border-zinc-100">
                    <a
                      href={printSlipUrl}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="px-3 py-1.5 bg-zinc-100 hover:bg-zinc-200 text-zinc-800 text-xs font-bold rounded-xl flex items-center space-x-1.5 transition-colors cursor-pointer"
                      title="View & Print Official Job Order Slip"
                    >
                      <ExternalLink className="w-3.5 h-3.5 text-zinc-500" />
                      <span>Print Slip</span>
                    </a>
                  </div>
                </div>
              </div>
            );
          })}
        </div>
      )}
    </div>
  );
};
