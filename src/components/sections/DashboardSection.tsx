import React from 'react';
import {
  AlertTriangle,
  ArrowRight,
  CheckCircle2,
  Clock,
  LayoutDashboard,
  MessageSquare,
  Package,
  RefreshCw,
  ShoppingCart,
  Truck,
  Users,
  XCircle,
} from 'lucide-react';
import type { MobileDashboardSummaryData } from '../../types';

interface DashboardSectionProps {
  summary: MobileDashboardSummaryData | null;
  loading: boolean;
  userName?: string;
  onRefresh: () => void;
  onOpenClients: () => void;
  onOpenModularDispatch: () => void;
  onOpenBom3Dispatch: () => void;
  onOpenOnSitePurchase: (clientId?: number) => void;
}

function getPurchaseBadgeClass(status: string): string {
  const s = (status || '').toLowerCase();
  if (s === 'accepted' || s === 'approved' || s === 'completed' || s === 'received' || s === 'recieved') {
    return 'bg-emerald-50 text-emerald-700 border-emerald-200';
  }
  if (s === 'rejected' || s === 'reject') {
    return 'bg-rose-50 text-rose-700 border-rose-200';
  }
  if (s === 'partial' || s === 'partially received') {
    return 'bg-sky-50 text-sky-700 border-sky-200';
  }
  return 'bg-amber-50 text-amber-700 border-amber-200';
}

function getBom3BadgeClass(status: string): string {
  switch (status) {
    case 'Received':
      return 'bg-emerald-50 text-emerald-700 border-emerald-200';
    case 'Field Dispatched':
      return 'bg-indigo-50 text-indigo-700 border-indigo-200';
    case 'Factory Dispatched':
      return 'bg-blue-50 text-blue-700 border-blue-200';
    case 'Short Material Request':
    case 'Pendency Reported':
      return 'bg-rose-50 text-rose-700 border-rose-200';
    case 'Rejected':
      return 'bg-red-100 text-red-700 border-red-200';
    default:
      return 'bg-amber-50 text-amber-700 border-amber-200';
  }
}

export const DashboardSection: React.FC<DashboardSectionProps> = ({
  summary,
  loading,
  userName,
  onRefresh,
  onOpenClients,
  onOpenModularDispatch,
  onOpenBom3Dispatch,
  onOpenOnSitePurchase,
}) => {
  const perms = summary?.permissions;
  const scopeLabel = summary?.scope_label || 'My Workspace';

  return (
    <div className="p-3.5 space-y-3.5">
      {/* Top Greeting / Workspace Header */}
      <div className="rounded-2xl bg-zinc-950 text-white p-4 border border-zinc-800 shadow-sm flex items-center justify-between gap-3">
        <div className="min-w-0">
          <div className="flex items-center gap-2">
            <LayoutDashboard className="w-4 h-4 text-amber-400 shrink-0" />
            <h2 className="text-sm font-extrabold tracking-tight truncate">
              {userName ? `${userName}'s Dashboard` : 'My Dashboard'}
            </h2>
          </div>
          <div className="mt-1 flex items-center gap-2 text-[11px] text-zinc-400">
            <span className="inline-flex items-center rounded-md bg-amber-400/15 border border-amber-400/30 px-2 py-0.5 text-[10px] font-bold text-amber-300">
              Scope: {scopeLabel}
            </span>
          </div>
        </div>
        <button
          type="button"
          onClick={onRefresh}
          disabled={loading}
          className="inline-flex items-center gap-1.5 rounded-xl bg-zinc-900 hover:bg-zinc-800 border border-zinc-700 px-3 py-2 text-xs font-bold text-zinc-100 cursor-pointer disabled:opacity-50 shrink-0"
        >
          <RefreshCw className={`w-3.5 h-3.5 text-amber-400 ${loading ? 'animate-spin' : ''}`} />
          <span>Refresh</span>
        </button>
      </div>

      {loading && !summary ? (
        <div className="rounded-2xl border border-slate-200 bg-white p-8 text-center text-xs text-slate-500">
          Loading your dashboard summary...
        </div>
      ) : (
        <>
          {/* 1. Total Clients & 2. Total Query Row */}
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            {(!summary || perms?.can_view_clients) && (
              <button
                type="button"
                onClick={onOpenClients}
                className="rounded-2xl border border-slate-200 bg-white p-4 text-left shadow-2xs hover:border-amber-400 transition-all cursor-pointer group"
              >
                <div className="flex items-center justify-between">
                  <span className="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    Total Clients
                  </span>
                  <div className="p-2 rounded-xl bg-sky-50 text-sky-600 border border-sky-200">
                    <Users className="w-4 h-4" />
                  </div>
                </div>
                <div className="mt-2 flex items-baseline justify-between">
                  <span className="text-3xl font-black text-slate-900">
                    {summary?.total_clients ?? 0}
                  </span>
                  <span className="inline-flex items-center gap-1 text-[11px] font-bold text-sky-600 group-hover:translate-x-0.5 transition-transform">
                    <span>Open Clients</span>
                    <ArrowRight className="w-3.5 h-3.5" />
                  </span>
                </div>
                <p className="mt-1 text-[11px] text-slate-500">
                  {scopeLabel} accessible to your account
                </p>
              </button>
            )}

            {perms?.can_view_queries && (
              <div className="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs space-y-2.5">
                <div className="flex items-center justify-between">
                  <span className="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    Total Query
                  </span>
                  <div className="p-2 rounded-xl bg-rose-50 text-rose-600 border border-rose-200">
                    <MessageSquare className="w-4 h-4" />
                  </div>
                </div>
                <div className="flex items-baseline justify-between gap-2">
                  <span className="text-3xl font-black text-slate-900">
                    {summary?.queries.total ?? 0}
                  </span>
                  <div className="flex items-center gap-1.5 text-[11px]">
                    <span className="rounded-full bg-amber-50 border border-amber-200 px-2 py-0.5 font-bold text-amber-800">
                      Pending: {summary?.queries.pending ?? 0}
                    </span>
                    <span className="rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 font-bold text-emerald-800">
                      Resolved: {summary?.queries.resolved ?? 0}
                    </span>
                  </div>
                </div>
                <div className="pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                  {perms?.can_view_modular_dispatch && (
                    <button
                      type="button"
                      onClick={onOpenModularDispatch}
                      className="text-slate-600 hover:text-sky-700 font-semibold cursor-pointer"
                    >
                      Modular: <strong className="text-slate-900">{summary?.queries.modular_total ?? 0}</strong> ({summary?.queries.modular_pending ?? 0} Open)
                    </button>
                  )}
                  {perms?.can_view_bom3_dispatch && (
                    <button
                      type="button"
                      onClick={onOpenBom3Dispatch}
                      className="text-slate-600 hover:text-blue-700 font-semibold cursor-pointer"
                    >
                      BOM 3: <strong className="text-slate-900">{summary?.queries.bom3_total ?? 0}</strong> ({summary?.queries.bom3_pending ?? 0} Open)
                    </button>
                  )}
                </div>
              </div>
            )}
          </div>

          {/* 3. On Site Purchase Request Accepted or Pending */}
          {perms?.can_view_onsite_purchase && (
            <div className="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs space-y-3">
              <div className="flex items-center justify-between">
                <div className="flex items-center gap-2">
                  <div className="p-2 rounded-xl bg-amber-50 text-amber-600 border border-amber-200">
                    <ShoppingCart className="w-4 h-4" />
                  </div>
                  <div>
                    <h3 className="text-xs font-extrabold text-slate-900 uppercase tracking-wide">
                      On Site Purchase Request (Accepted / Pending)
                    </h3>
                    <p className="text-[11px] text-slate-500">
                      Total Requests: <strong>{summary?.on_site_purchase.total ?? 0}</strong> &bull; Items: <strong>{summary?.on_site_purchase.items_total ?? 0}</strong>
                    </p>
                  </div>
                </div>
                <button
                  type="button"
                  onClick={() => onOpenOnSitePurchase()}
                  className="text-[11px] font-bold text-amber-700 hover:text-amber-900 inline-flex items-center gap-1 cursor-pointer"
                >
                  <span>View All</span>
                  <ArrowRight className="w-3.5 h-3.5" />
                </button>
              </div>

              <div className="grid grid-cols-3 gap-2 text-center">
                <div className="rounded-xl border border-emerald-200 bg-emerald-50/70 p-2.5">
                  <div className="text-[10px] font-bold uppercase text-emerald-700 flex items-center justify-center gap-1">
                    <CheckCircle2 className="w-3 h-3" />
                    <span>Accepted</span>
                  </div>
                  <div className="mt-1 text-xl font-black text-emerald-900">
                    {summary?.on_site_purchase.accepted ?? 0}
                  </div>
                </div>
                <div className="rounded-xl border border-amber-200 bg-amber-50/70 p-2.5">
                  <div className="text-[10px] font-bold uppercase text-amber-700 flex items-center justify-center gap-1">
                    <Clock className="w-3 h-3" />
                    <span>Pending</span>
                  </div>
                  <div className="mt-1 text-xl font-black text-amber-900">
                    {summary?.on_site_purchase.pending ?? 0}
                  </div>
                </div>
                <div className="rounded-xl border border-rose-200 bg-rose-50/70 p-2.5">
                  <div className="text-[10px] font-bold uppercase text-rose-700 flex items-center justify-center gap-1">
                    <XCircle className="w-3 h-3" />
                    <span>Rejected</span>
                  </div>
                  <div className="mt-1 text-xl font-black text-rose-900">
                    {summary?.on_site_purchase.rejected ?? 0}
                  </div>
                </div>
              </div>
            </div>
          )}

          {/* 4. Modular Dispatch Pending & Accepted */}
          {perms?.can_view_modular_dispatch && (
            <div className="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs space-y-3">
              <div className="flex items-center justify-between">
                <div className="flex items-center gap-2">
                  <div className="p-2 rounded-xl bg-sky-50 text-sky-600 border border-sky-200">
                    <Truck className="w-4 h-4" />
                  </div>
                  <div>
                    <h3 className="text-xs font-extrabold text-slate-900 uppercase tracking-wide">
                      Modular Dispatch (Pending &amp; Accepted)
                    </h3>
                    <p className="text-[11px] text-slate-500">
                      Total Modular Dispatch Lots: <strong>{summary?.modular_dispatch.total ?? 0}</strong>
                    </p>
                  </div>
                </div>
                <button
                  type="button"
                  onClick={onOpenModularDispatch}
                  className="text-[11px] font-bold text-sky-700 hover:text-sky-900 inline-flex items-center gap-1 cursor-pointer"
                >
                  <span>Open</span>
                  <ArrowRight className="w-3.5 h-3.5" />
                </button>
              </div>

              <div className="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center">
                <div className="rounded-xl border border-amber-200 bg-amber-50/70 p-2.5">
                  <div className="text-[10px] font-bold uppercase text-amber-700">Pending</div>
                  <div className="mt-1 text-xl font-black text-amber-900">
                    {summary?.modular_dispatch.pending ?? 0}
                  </div>
                </div>
                <div className="rounded-xl border border-emerald-200 bg-emerald-50/70 p-2.5">
                  <div className="text-[10px] font-bold uppercase text-emerald-700">Accepted</div>
                  <div className="mt-1 text-xl font-black text-emerald-900">
                    {summary?.modular_dispatch.accepted ?? 0}
                  </div>
                </div>
                <div className="rounded-xl border border-indigo-200 bg-indigo-50/70 p-2.5">
                  <div className="text-[10px] font-bold uppercase text-indigo-700">Field Dispatched</div>
                  <div className="mt-1 text-xl font-black text-indigo-900">
                    {summary?.modular_dispatch.field_dispatched ?? 0}
                  </div>
                </div>
                <div className="rounded-xl border border-teal-200 bg-teal-50/70 p-2.5">
                  <div className="text-[10px] font-bold uppercase text-teal-700">Received</div>
                  <div className="mt-1 text-xl font-black text-teal-900">
                    {summary?.modular_dispatch.received ?? 0}
                  </div>
                </div>
              </div>
            </div>
          )}

          {/* 5. On Site Purchase Req (Recent Requests & Item Status) */}
          {perms?.can_view_onsite_purchase && (
            <div className="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs space-y-3">
              <div className="flex items-center justify-between">
                <div className="flex items-center gap-2">
                  <div className="p-2 rounded-xl bg-rose-50 text-rose-600 border border-rose-200">
                    <Package className="w-4 h-4" />
                  </div>
                  <div>
                    <h3 className="text-xs font-extrabold text-slate-900 uppercase tracking-wide">
                      On Site Purchase Req
                    </h3>
                    <p className="text-[11px] text-slate-500">
                      Items — Ordered: <strong>{summary?.on_site_purchase.items_ordered ?? 0}</strong> &bull; Pending: <strong>{summary?.on_site_purchase.items_pending ?? 0}</strong> &bull; Received: <strong>{summary?.on_site_purchase.items_received ?? 0}</strong>
                    </p>
                  </div>
                </div>
                <button
                  type="button"
                  onClick={() => onOpenOnSitePurchase()}
                  className="text-[11px] font-bold text-rose-700 hover:text-rose-900 inline-flex items-center gap-1 cursor-pointer"
                >
                  <span>All Requests</span>
                  <ArrowRight className="w-3.5 h-3.5" />
                </button>
              </div>

              {!summary?.on_site_purchase.recent || summary.on_site_purchase.recent.length === 0 ? (
                <div className="rounded-xl border border-dashed border-slate-200 bg-slate-50 p-3 text-center text-[11px] text-slate-500">
                  No On Site Purchase Requests for your assigned clients.
                </div>
              ) : (
                <div className="space-y-2">
                  {summary.on_site_purchase.recent.map((req) => (
                    <button
                      key={req.id}
                      type="button"
                      onClick={() => onOpenOnSitePurchase(req.client_id)}
                      className="w-full rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-slate-100/80 px-3 py-2 text-left flex items-center justify-between gap-2 transition-colors cursor-pointer"
                    >
                      <div className="min-w-0 flex-1">
                        <div className="flex items-center gap-1.5 text-xs font-bold text-slate-900">
                          <span>{req.purchase_no}</span>
                          <span className="text-[10px] font-semibold text-slate-500">
                            ({req.items_count} {req.items_count === 1 ? 'Item' : 'Items'})
                          </span>
                        </div>
                        <div className="text-[11px] text-slate-600 truncate">
                          {req.client_name} <span className="font-mono text-[10px] text-sky-700">({req.client_sr_id})</span>
                        </div>
                      </div>
                      <span
                        className={`shrink-0 rounded-full border px-2.5 py-0.5 text-[10px] font-bold ${getPurchaseBadgeClass(req.request_status || req.status)}`}
                      >
                        {req.request_status || req.status}
                      </span>
                    </button>
                  ))}
                </div>
              )}
            </div>
          )}

          {/* 6. BOM 3 Dispatch with Status */}
          {perms?.can_view_bom3_dispatch && (
            <div className="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs space-y-3">
              <div className="flex items-center justify-between">
                <div className="flex items-center gap-2">
                  <div className="p-2 rounded-xl bg-blue-50 text-blue-600 border border-blue-200">
                    <Package className="w-4 h-4" />
                  </div>
                  <div>
                    <h3 className="text-xs font-extrabold text-slate-900 uppercase tracking-wide">
                      BOM 3 Dispatch with Status
                    </h3>
                    <p className="text-[11px] text-slate-500">
                      Total BOM 3 Files: <strong>{summary?.bom3_dispatch.total ?? 0}</strong>
                    </p>
                  </div>
                </div>
                <button
                  type="button"
                  onClick={onOpenBom3Dispatch}
                  className="text-[11px] font-bold text-blue-700 hover:text-blue-900 inline-flex items-center gap-1 cursor-pointer"
                >
                  <span>Open</span>
                  <ArrowRight className="w-3.5 h-3.5" />
                </button>
              </div>

              <div className="grid grid-cols-3 gap-2 text-center">
                <div className="rounded-xl border border-amber-200 bg-amber-50/70 p-2">
                  <div className="text-[10px] font-bold text-amber-700">Pending</div>
                  <div className="text-lg font-black text-amber-900">{summary?.bom3_dispatch.pending ?? 0}</div>
                </div>
                <div className="rounded-xl border border-blue-200 bg-blue-50/70 p-2">
                  <div className="text-[10px] font-bold text-blue-700">Factory</div>
                  <div className="text-lg font-black text-blue-900">{summary?.bom3_dispatch.factory_dispatched ?? 0}</div>
                </div>
                <div className="rounded-xl border border-indigo-200 bg-indigo-50/70 p-2">
                  <div className="text-[10px] font-bold text-indigo-700">Field</div>
                  <div className="text-lg font-black text-indigo-900">{summary?.bom3_dispatch.field_dispatched ?? 0}</div>
                </div>
                <div className="rounded-xl border border-emerald-200 bg-emerald-50/70 p-2">
                  <div className="text-[10px] font-bold text-emerald-700">Received</div>
                  <div className="text-lg font-black text-emerald-900">{summary?.bom3_dispatch.received ?? 0}</div>
                </div>
                <div className="rounded-xl border border-rose-200 bg-rose-50/70 p-2">
                  <div className="text-[10px] font-bold text-rose-700 inline-flex items-center justify-center gap-0.5">
                    <AlertTriangle className="w-2.5 h-2.5" />
                    <span>Short Mat.</span>
                  </div>
                  <div className="text-lg font-black text-rose-900">{summary?.bom3_dispatch.short_material ?? 0}</div>
                </div>
                <div className="rounded-xl border border-red-200 bg-red-50/70 p-2">
                  <div className="text-[10px] font-bold text-red-700">Rejected</div>
                  <div className="text-lg font-black text-red-900">{summary?.bom3_dispatch.rejected ?? 0}</div>
                </div>
              </div>

              {Array.isArray(summary?.bom3_dispatch.recent) && summary!.bom3_dispatch.recent.length > 0 && (
                <div className="space-y-1.5 pt-1">
                  {summary!.bom3_dispatch.recent.map((b3) => (
                    <button
                      key={b3.id}
                      type="button"
                      onClick={onOpenBom3Dispatch}
                      className="w-full rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-slate-100/80 px-3 py-2 text-left flex items-center justify-between gap-2 transition-colors cursor-pointer"
                    >
                      <div className="min-w-0 flex-1">
                        <div className="text-xs font-bold text-slate-900 truncate">{b3.file_name}</div>
                        <div className="text-[11px] text-slate-600 truncate">
                          {b3.client_name} <span className="font-mono text-[10px] text-blue-700">({b3.client_sr_id})</span> &bull; Packets: {b3.no_of_box}
                        </div>
                      </div>
                      <span
                        className={`shrink-0 rounded-full border px-2.5 py-0.5 text-[10px] font-bold ${getBom3BadgeClass(b3.status)}`}
                      >
                        {b3.status}
                      </span>
                    </button>
                  ))}
                </div>
              )}
            </div>
          )}
        </>
      )}
    </div>
  );
};
