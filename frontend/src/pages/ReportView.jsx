import { useState, useEffect } from 'react';
import { useParams, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { reports as reportsApi } from '../api';

export default function ReportView() {
  const { id } = useParams();
  const { user } = useAuth();
  const navigate = useNavigate();
  const [report, setReport] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    reportsApi
      .get(id)
      .then((res) => setReport(res.data))
      .catch((err) => setError(err.message))
      .finally(() => setLoading(false));
  }, [id]);

  async function updateStatus(status) {
    try {
      await reportsApi.updateStatus(id, status);
      setReport((r) => (r ? { ...r, status } : r));
    } catch (err) {
      setError(err.message);
    }
  }

  if (!user) return null;
  if (loading) {
    return (
      <div className="relative z-10 max-w-4xl mx-auto p-6">
        <div className="flex items-center gap-2 text-zinc-500">
          <span className="size-4 animate-spin rounded-full border-2 border-violet-500 border-t-transparent" />
          Loading...
        </div>
      </div>
    );
  }
  if (error || !report) {
    return (
      <div className="relative z-10 max-w-4xl mx-auto p-6">
        <p className="text-red-400">{error || 'Report not found'}</p>
      </div>
    );
  }

  return (
    <div className="relative z-10 max-w-4xl mx-auto p-6 sm:p-8">
      <button
        type="button"
        onClick={() => navigate('/dashboard')}
        className="mb-6 rounded-xl border border-white/10 px-4 py-2 text-sm font-medium text-zinc-400 hover:bg-white/5 hover:text-white transition-all"
      >
        ← Back to dashboard
      </button>
      <article className="glass-card p-8">
        <h1 className="text-xl font-bold text-white">{report.subject}</h1>
        <div className="mt-4 flex flex-wrap items-center gap-4 text-sm text-zinc-500">
          <span>{new Date(report.created_at).toLocaleString()}</span>
          <span>Link: {report.magic_link?.name || '—'}</span>
          <span>{report.is_anonymous ? 'Anonymous' : report.reporter_email}</span>
        </div>
        <div className="mt-5 flex flex-wrap items-center gap-4">
          <div className="flex items-center gap-3">
            <span className="text-sm font-medium text-zinc-400">Status</span>
            <select
              value={report.status}
              onChange={(e) => updateStatus(e.target.value)}
              className="rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-sm text-zinc-300 focus:border-violet-500/50 focus:outline-none focus:ring-1 focus:ring-violet-500/30"
            >
              <option value="pending">Pending</option>
              <option value="read">Read</option>
              <option value="closed">Closed</option>
            </select>
          </div>
          {report.attachment_original_name && (
            <button
              type="button"
              onClick={() => reportsApi.downloadAttachment(id, report.attachment_original_name)}
              className="inline-flex items-center gap-2 rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-sm font-medium text-violet-300 hover:bg-white/10 transition-colors"
            >
              <svg className="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
              </svg>
              Download attachment
            </button>
          )}
        </div>
        <div className="mt-8 pt-6 border-t border-white/5 whitespace-pre-wrap text-zinc-300 leading-relaxed">
          {report.body}
        </div>
      </article>
    </div>
  );
}
