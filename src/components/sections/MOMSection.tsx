import React, { useState, useEffect, useCallback } from 'react';
import { ClientProject, MOMItem } from '../../types';
import { FileCheck, Image as ImageIcon, RotateCw, ExternalLink, FileText, AlertCircle } from 'lucide-react';
import { fetchMomChecklistList } from '../../services/clientApi';

interface MOMSectionProps {
  momList?: MOMItem[];
  client?: ClientProject | null;
  showAllClients?: boolean;
  authToken?: string;
  showToast?: (msg: string) => void;
  onUpdateMOM?: (item: MOMItem) => void;
}

export const MOMSection: React.FC<MOMSectionProps> = ({
  momList = [],
  client,
  showAllClients = false,
  authToken = '',
  showToast,
}) => {
  const [items, setItems] = useState<MOMItem[]>(momList);
  const [loading, setLoading] = useState<boolean>(false);
  const [statusFilter, setStatusFilter] = useState<string>('All');
  const [searchTerm, setSearchTerm] = useState<string>('');
  const [errorMsg, setErrorMsg] = useState<string | null>(null);

  const loadData = useCallback(async () => {
    if (!authToken) return;
    setLoading(true);
    setErrorMsg(null);
    try {
      const targetClientId = !showAllClients && client?.clientIdNum ? client.clientIdNum : undefined;
      const res = await fetchMomChecklistList(authToken, targetClientId);
      if (res.status) {
        setItems(res.items);
      } else {
        setItems([]);
        if (res.message) setErrorMsg(res.message);
      }
    } catch (err: any) {
      setErrorMsg(err?.message || 'Failed to load MoM records');
    } finally {
      setLoading(false);
    }
  }, [authToken, showAllClients, client?.clientIdNum]);

  useEffect(() => {
    if (authToken) {
      loadData();
    } else {
      setItems(momList);
    }
  }, [authToken, loadData]);

  const filteredItems = items.filter((item) => {
    if (statusFilter !== 'All' && (item.status || 'Pending').toLowerCase() !== statusFilter.toLowerCase()) {
      return false;
    }
    const q = searchTerm.trim().toLowerCase();
    if (!q) return true;
    return (
      (item.fileName || '').toLowerCase().includes(q) ||
      (item.clientName || '').toLowerCase().includes(q) ||
      (item.clientSrId || '').toLowerCase().includes(q) ||
      (item.status || '').toLowerCase().includes(q)
    );
  });

  const getStatusBadgeClass = (status?: string) => {
    const s = (status || 'Pending').toLowerCase();
    if (s === 'approved' || s === 'accepted') return 'bg-emerald-100 text-emerald-800 border-emerald-200';
    if (s === 'reject' || s === 'rejected') return 'bg-rose-100 text-rose-800 border-rose-200';
    return 'bg-amber-100 text-amber-800 border-amber-200';
  };

  return (
    <div className="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm space-y-3.5">
      {/* Header */}
      <div className="flex items-center justify-between border-b-2 border-amber-500 pb-2.5 gap-2">
        <div className="flex items-center space-x-2 min-w-0">
          <FileCheck className="w-4 h-4 text-amber-600 shrink-0" />
          <h2 className="text-sm font-extrabold text-slate-900 truncate">MoM / Checklist</h2>
          <span className="text-[10px] font-bold px-2 py-0.5 rounded-full bg-zinc-100 text-zinc-700 border border-zinc-200">
            {filteredItems.length}
          </span>
        </div>

        <button
          type="button"
          onClick={() => {
            loadData();
            showToast?.('Refreshing MoM / Checklist...');
          }}
          disabled={loading}
          className="px-2.5 py-1.5 bg-zinc-900 hover:bg-zinc-800 text-white rounded-lg text-[11px] font-bold flex items-center space-x-1 cursor-pointer disabled:opacity-50"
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
          placeholder="Search MoM file or client..."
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

      {/* MOM Records List */}
      {loading && items.length === 0 ? (
        <div className="py-8 text-center text-xs text-slate-500">Loading MoM / Checklist records...</div>
      ) : filteredItems.length === 0 ? (
        <div className="py-8 text-center bg-slate-50 rounded-xl border border-dashed border-slate-200 text-xs text-slate-500">
          No MoM / Checklist records found.
        </div>
      ) : (
        <div className="space-y-2.5">
          {filteredItems.map((item) => {
            const attachedFiles = item.files && item.files.length > 0
              ? item.files
              : item.fileUrl && item.fileUrl !== '#'
              ? [{ fileName: item.fileName || 'Document', url: item.fileUrl, is_image: item.thumbnailUrl ? 1 : 0 }]
              : [];

            return (
              <div
                key={item.id}
                className="bg-slate-50 rounded-xl p-3 border border-slate-200 space-y-2 text-xs"
              >
                <div className="flex items-start justify-between gap-2.5">
                  <div className="flex items-start space-x-3 min-w-0">
                    <div className="w-12 h-14 rounded-lg overflow-hidden border border-slate-300 bg-slate-200 shrink-0">
                      {item.thumbnailUrl ? (
                        <img
                          src={item.thumbnailUrl}
                          alt={item.fileName}
                          className="w-full h-full object-cover"
                        />
                      ) : (
                        <div className="w-full h-full flex items-center justify-center text-slate-400">
                          <ImageIcon className="w-5 h-5" />
                        </div>
                      )}
                    </div>

                    <div className="min-w-0">
                      {(showAllClients || item.clientName) && item.clientName !== '-' && (
                        <div className="text-[10px] font-bold text-amber-700 mb-0.5 truncate">
                          {item.clientSrId && item.clientSrId !== '-' ? `${item.clientSrId} • ` : ''}
                          {item.clientName}
                        </div>
                      )}
                      <h4 className="font-bold text-slate-900 text-xs break-words">{item.fileName}</h4>
                      <p className="text-[10px] text-slate-500 mt-0.5">{item.date || 'N/A'}</p>
                    </div>
                  </div>

                  <span
                    className={`px-2 py-0.5 rounded border text-[10px] font-bold uppercase shrink-0 ${getStatusBadgeClass(item.status)}`}
                  >
                    {item.status || 'Pending'}
                  </span>
                </div>

                {attachedFiles.length > 0 && (
                  <div className="flex flex-wrap gap-1.5 pt-1 border-t border-slate-200/70">
                    {attachedFiles.map((f, idx) => (
                      <a
                        key={idx}
                        href={f.url}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg bg-white hover:bg-amber-50 border border-slate-300 text-slate-800 font-semibold text-[11px] transition-colors"
                      >
                        <FileText className="w-3 h-3 text-amber-600 shrink-0" />
                        <span className="truncate max-w-[160px]">{f.fileName}</span>
                        <ExternalLink className="w-3 h-3 text-slate-400 shrink-0" />
                      </a>
                    ))}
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
