import React from 'react';
import { ClientProject } from '../types';
import { FileText, ChevronRight, CheckCircle2, Clock, AlertCircle, CalendarCheck, Package } from 'lucide-react';

interface ClientListCardProps {
  client: ClientProject;
  onSelectClient: (client: ClientProject) => void;
  onOpenDetails: (client: ClientProject) => void;
  onOpenWorkflow: (client: ClientProject) => void;
  onOpenBoq?: (client: ClientProject) => void;
  onOpenFinalValidation?: (client: ClientProject) => void;
  onOpenOnSitePurchaseWithItem?: (client: ClientProject) => void;
}

export const ClientListCard: React.FC<ClientListCardProps> = ({
  client,
  onSelectClient,
  onOpenBoq,
  onOpenFinalValidation,
  onOpenOnSitePurchaseWithItem,
}) => {
  if (!client) return null;

  const ktStatus = client.ktRequest?.status || 'NA';
  const ktDate = client.ktRequest?.date || 'NA';
  const valDate = client.validationDate || 'N/A';
  const rawDesigner = (client.assignedTeam?.designer || '').trim();
  const designerDisplay =
    rawDesigner && rawDesigner !== 'Not Assigned'
      ? `Designer: ${rawDesigner}`
      : 'Not Assigned';

  return (
    <div className="bg-white rounded-xl border border-zinc-200 shadow-xs hover:shadow-md hover:border-amber-400/50 transition-all p-3.5 mb-3 text-zinc-800 relative overflow-hidden group">
      {/* Top Header Row: Client ID + Phase + Client Name/Date & KT Status Badge */}
      <div className="flex items-start justify-between gap-2 pb-2 mb-2 border-b border-zinc-100">
        <div className="min-w-0 flex-1">
          <div className="flex items-center flex-wrap gap-1.5">
            <button
              type="button"
              onClick={() => onSelectClient(client)}
              className="text-xs font-bold text-zinc-900 hover:text-amber-600 transition-colors flex items-center cursor-pointer"
            >
              <span className="bg-zinc-900 text-amber-400 px-2 py-0.5 rounded font-mono text-[11px] font-bold">
                {client.id}
              </span>
            </button>
            <span className="text-[10px] font-extrabold px-2 py-0.5 rounded bg-amber-400/15 text-amber-800 border border-amber-400/30 uppercase">
              {client.phase || 'PHASE 1'}
            </span>
          </div>
          <h3
            onClick={() => onSelectClient(client)}
            className="text-sm font-bold text-zinc-900 mt-1 cursor-pointer hover:text-amber-600 transition-colors truncate"
          >
            {client.name}
          </h3>
          <p className="text-[10px] text-zinc-400 font-mono mt-0.5">{client.date || 'N/A'}</p>
        </div>

        {/* Right KT Request Status Badge */}
        <div className="text-right shrink-0">
          {ktStatus === 'Accepted' && (
            <div className="bg-emerald-50 border border-emerald-200 text-emerald-700 px-2.5 py-1 rounded-md text-[10px] font-bold inline-flex items-center space-x-1 shadow-2xs">
              <CheckCircle2 className="w-3 h-3 text-emerald-600 shrink-0" />
              <span>KT: Accepted</span>
            </div>
          )}
          {ktStatus === 'Pending' && (
            <div className="bg-amber-50 border border-amber-200 text-amber-800 px-2.5 py-1 rounded-md text-[10px] font-bold inline-flex items-center space-x-1 shadow-2xs">
              <Clock className="w-3 h-3 text-amber-600 shrink-0" />
              <span>KT: Pending</span>
            </div>
          )}
          {ktStatus === 'Rejected' && (
            <div className="bg-rose-50 border border-rose-200 text-rose-700 px-2.5 py-1 rounded-md text-[10px] font-bold inline-flex items-center space-x-1 shadow-2xs">
              <AlertCircle className="w-3 h-3 text-rose-600 shrink-0" />
              <span>KT: Rejected</span>
            </div>
          )}
          {ktStatus === 'NA' && (
            <div className="bg-zinc-100 border border-zinc-200 text-zinc-500 px-2 py-0.5 rounded text-[10px] font-semibold inline-block">
              KT: NA
            </div>
          )}
        </div>
      </div>

      {/* Middle KT Request & Validation Date Box */}
      <div className="grid grid-cols-2 gap-2 text-xs py-2 bg-zinc-50 rounded-xl px-3 my-2 border border-zinc-200/80 shadow-2xs">
        <div className="min-w-0">
          <span className="text-[10px] text-zinc-400 font-bold block uppercase tracking-wider">
            KT Request
          </span>
          <div className="flex items-center flex-wrap gap-x-1 mt-0.5">
            <span
              className={`text-xs font-bold ${
                ktStatus === 'Accepted'
                  ? 'text-emerald-700'
                  : ktStatus === 'Rejected'
                  ? 'text-rose-700'
                  : ktStatus === 'Pending'
                  ? 'text-amber-700'
                  : 'text-zinc-600'
              }`}
            >
              {ktStatus}
            </span>
            <span className="text-[10px] text-zinc-500 font-medium">({ktDate})</span>
          </div>
        </div>

        <div className="border-l border-zinc-200 pl-2.5 min-w-0">
          <span className="text-[10px] text-zinc-400 font-bold block uppercase tracking-wider">
            Validation Date
          </span>
          <span className="text-xs font-bold text-zinc-800 mt-0.5 flex items-center space-x-1">
            <CalendarCheck className="w-3.5 h-3.5 text-amber-500 shrink-0" />
            <span className="truncate">{valDate}</span>
          </span>
        </div>
      </div>

      {/* Assigned Team Row: Designers Only */}
      <div className="text-[11px] text-zinc-600 my-2">
        <div className="flex items-start justify-between gap-2">
          <span className="text-zinc-400 font-medium shrink-0">Assigned Team:</span>
          <span className="font-medium text-zinc-700 text-right truncate">
            {designerDisplay}
          </span>
        </div>
      </div>

      {/* Action Buttons Row: BOQ, Drawing, On Site Purchase Request & Details */}
      <div className="pt-2 border-t border-zinc-100 flex flex-wrap items-center justify-between gap-1.5">
        <div className="flex flex-wrap items-center gap-1.5">
          {onOpenBoq && (
            <button
              type="button"
              onClick={(e) => {
                e.stopPropagation();
                onOpenBoq(client);
              }}
              className="px-2 py-1.5 rounded-md bg-amber-400 text-zinc-950 hover:bg-amber-500 font-extrabold text-xs flex items-center space-x-1 cursor-pointer shadow-2xs transition-colors"
              title="View BOQ List & PDFs"
            >
              <FileText className="w-3.5 h-3.5 shrink-0" />
              <span className="text-[10px] uppercase font-black tracking-wider">BOQ</span>
            </button>
          )}

          {onOpenFinalValidation && (
            <button
              type="button"
              onClick={(e) => {
                e.stopPropagation();
                onOpenFinalValidation(client);
              }}
              className="px-2 py-1.5 rounded-md bg-purple-50 hover:bg-purple-100 text-purple-950 border border-purple-200/80 text-xs font-bold flex items-center space-x-1 cursor-pointer shadow-2xs transition-colors"
              title="View Drawing"
            >
              <FileText className="w-3.5 h-3.5 text-purple-600 shrink-0" />
              <span className="text-[10px] font-black uppercase tracking-wider">Drawing</span>
            </button>
          )}

          {onOpenOnSitePurchaseWithItem && (
            <button
              type="button"
              onClick={(e) => {
                e.stopPropagation();
                onOpenOnSitePurchaseWithItem(client);
              }}
              className="px-2 py-1.5 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-950 border border-rose-200/80 text-xs font-bold flex items-center space-x-1 cursor-pointer shadow-2xs transition-colors"
              title="On Site Purchase Request"
            >
              <Package className="w-3.5 h-3.5 text-rose-600 shrink-0" />
              <span className="text-[10px] font-black uppercase tracking-wider">On Site Purchase Request</span>
            </button>
          )}
        </div>

        <button
          type="button"
          onClick={() => onSelectClient(client)}
          className="px-3 py-1.5 bg-amber-400 hover:bg-amber-500 text-zinc-950 rounded-lg text-xs font-extrabold flex items-center space-x-1 cursor-pointer shadow-xs transition-colors ml-auto"
        >
          <span>Details</span>
          <ChevronRight className="w-4 h-4" />
        </button>
      </div>
    </div>
  );
};
