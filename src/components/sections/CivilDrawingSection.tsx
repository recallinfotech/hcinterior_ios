import React, { useState, useEffect, useCallback } from 'react';
import { ClientProject, CivilDrawing } from '../../types';
import { PencilRuler, RotateCw, FileText, ExternalLink, AlertCircle, User } from 'lucide-react';
import { fetchCivilDrawingList } from '../../services/clientApi';

interface CivilDrawingSectionProps {
  drawings?: CivilDrawing[];
  client?: ClientProject | null;
  showAllClients?: boolean;
  authToken?: string;
  showToast?: (msg: string) => void;
  onAddDrawing?: () => void;
}

export const CivilDrawingSection: React.FC<CivilDrawingSectionProps> = ({
  drawings: initialDrawings = [],
  client,
  showAllClients = false,
  authToken = '',
  showToast,
}) => {
  const [drawingList, setDrawingList] = useState<CivilDrawing[]>(initialDrawings);
  const [loading, setLoading] = useState<boolean>(false);
  const [statusFilter, setStatusFilter] = useState<string>('All');
  const [searchTerm, setSearchTerm] = useState<string>('');
  const [errorMsg, setErrorMsg] = useState<string | null>(null);

  const loadDrawings = useCallback(async () => {
    if (!authToken) return;
    setLoading(true);
    setErrorMsg(null);
    try {
      const targetClientId = !showAllClients && client?.clientIdNum ? client.clientIdNum : undefined;
      const res = await fetchCivilDrawingList(authToken, targetClientId);
      if (res.status) {
        setDrawingList(res.items);
      } else {
        setDrawingList([]);
        if (res.message) setErrorMsg(res.message);
      }
    } catch (err: any) {
      setErrorMsg(err?.message || 'Failed to load Civil Drawings');
    } finally {
      setLoading(false);
    }
  }, [authToken, showAllClients, client?.clientIdNum]);

  useEffect(() => {
    if (authToken) {
      loadDrawings();
    } else {
      setDrawingList(initialDrawings);
    }
  }, [authToken, loadDrawings]);

  const filteredDrawings = drawingList.filter((d) => {
    if (statusFilter !== 'All' && (d.status || 'Pending').toLowerCase() !== statusFilter.toLowerCase()) {
      return false;
    }
    const q = searchTerm.trim().toLowerCase();
    if (!q) return true;
    return (
      (d.fileName || '').toLowerCase().includes(q) ||
      (d.clientName || '').toLowerCase().includes(q) ||
      (d.clientSrId || '').toLowerCase().includes(q) ||
      (d.designType || '').toLowerCase().includes(q) ||
      (d.uploadedBy || '').toLowerCase().includes(q)
    );
  });

  const getStatusClass = (status: string) => {
    const s = (status || '').toLowerCase();
    if (s === 'approved' || s === 'accepted') return 'bg-emerald-100 text-emerald-800 border-emerald-200';
    if (s === 'reject' || s === 'rejected') return 'bg-rose-100 text-rose-800 border-rose-200';
    return 'bg-amber-100 text-amber-800 border-amber-200';
  };

  return (
    <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 space-y-3.5">
      {/* Header */}
      <div className="flex items-center justify-between border-b-2 border-amber-500 pb-2.5 gap-2">
        <div className="flex items-center space-x-2 min-w-0">
          <PencilRuler className="w-4 h-4 text-amber-600 shrink-0" />
          <h3 className="text-sm font-extrabold text-slate-900 truncate">Civil Drawing</h3>
          <span className="text-[10px] font-bold px-2 py-0.5 rounded-full bg-zinc-100 text-zinc-700 border border-zinc-200">
            {filteredDrawings.length}
          </span>
        </div>

        <button
          type="button"
          onClick={() => {
            loadDrawings();
            showToast?.('Refreshing Civil Drawings...');
          }}
          disabled={loading}
          className="px-2.5 py-1.5 bg-zinc-900 hover:bg-zinc-800 text-white text-[11px] font-bold rounded-lg flex items-center space-x-1 cursor-pointer disabled:opacity-50"
        >
          <RotateCw className={`w-3.5 h-3.5 text-amber-400 ${loading ? 'animate-spin' : ''}`} />
          <span>Refresh</span>
        </button>
      </div>

      {/* Filters */}
      <div className="flex flex-wrap items-center gap-2">
        <input
          type="text"
          value={searchTerm}
          onChange={(e) => setSearchTerm(e.target.value)}
          placeholder="Search drawing, client, uploader..."
          className="flex-1 min-w-[160px] bg-slate-50 border border-slate-200 rounded-lg px-3 py-1.5 text-xs text-slate-800 focus:outline-none focus:border-amber-500"
        />
        <select
          value={statusFilter}
          onChange={(e) => setStatusFilter(e.target.value)}
          className="bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-700 focus:outline-none focus:border-amber-500"
        >
          <option value="All">All Status</option>
          <option value="Approved">Approved</option>
          <option value="Pending">Pending</option>
          <option value="Reject">Reject</option>
        </select>
      </div>

      {errorMsg && (
        <div className="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-center space-x-2">
          <AlertCircle className="w-4 h-4 shrink-0" />
          <span>{errorMsg}</span>
        </div>
      )}

      {/* Drawings Cards */}
      {loading && drawingList.length === 0 ? (
        <div className="py-8 text-center text-xs text-slate-500">Loading Civil Drawings...</div>
      ) : filteredDrawings.length === 0 ? (
        <div className="py-8 text-center bg-slate-50 rounded-xl border border-dashed border-slate-200 text-xs text-slate-500">
          No Civil Drawings found.
        </div>
      ) : (
        <div className="space-y-2.5">
          {filteredDrawings.map((drw) => {
            const attachedFiles = drw.files && drw.files.length > 0
              ? drw.files
              : drw.fileUrl && drw.fileUrl !== '#'
              ? [{ fileName: drw.fileName || 'Drawing File', url: drw.fileUrl.startsWith('http') ? drw.fileUrl : `https://crm.hcinterior.in/uploads/${drw.fileUrl}`, is_image: 0 }]
              : [];

            return (
              <div
                key={drw.id}
                className="bg-slate-50 rounded-xl p-3 border border-slate-200 space-y-2 text-xs"
              >
                <div className="flex items-start justify-between gap-2">
                  <div className="min-w-0 flex-1">
                    {(showAllClients || drw.clientName) && drw.clientName !== '-' && (
                      <div className="text-[10px] font-bold text-amber-700 mb-0.5 truncate">
                        {drw.clientSrId && drw.clientSrId !== '-' ? `${drw.clientSrId} • ` : ''}
                        {drw.clientName}
                      </div>
                    )}
                    <h4 className="font-bold text-slate-900 break-words">{drw.fileName}</h4>
                    <div className="flex flex-wrap items-center gap-x-3 gap-y-1 text-[10px] text-slate-500 mt-1">
                      <span className="font-semibold text-slate-700">{drw.designType}</span>
                      <span className="inline-flex items-center space-x-1">
                        <User className="w-3 h-3 text-slate-400" />
                        <span>{drw.uploadedBy}</span>
                      </span>
                      <span className="font-mono">{drw.date || 'N/A'}</span>
                    </div>
                  </div>

                  <span className={`px-2 py-0.5 rounded border text-[10px] font-bold uppercase shrink-0 ${getStatusClass(drw.status)}`}>
                    {drw.status}
                  </span>
                </div>

                {drw.remark && (
                  <div className="text-[11px] text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-2.5 py-1.5">
                    <strong>Remark:</strong> {drw.remark}
                  </div>
                )}

                {(attachedFiles.length > 0 || drw.uploadUrl) && (
                  <div className="flex flex-wrap gap-1.5 pt-1 border-t border-slate-200/70">
                    {attachedFiles.map((f, idx) => (
                      <a
                        key={idx}
                        href={f.url}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-lg bg-white hover:bg-amber-50 border border-slate-300 text-slate-800 font-semibold text-[11px] transition-colors"
                      >
                        <FileText className="w-3 h-3 text-cyan-600 shrink-0" />
                        <span className="truncate max-w-[160px]">{f.fileName}</span>
                        <ExternalLink className="w-3 h-3 text-slate-400 shrink-0" />
                      </a>
                    ))}

                    {drw.uploadUrl && (
                      <a
                        href={drw.uploadUrl}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 border border-sky-200 text-sky-800 font-semibold text-[11px] transition-colors"
                      >
                        <span>External Link</span>
                        <ExternalLink className="w-3 h-3 shrink-0" />
                      </a>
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
