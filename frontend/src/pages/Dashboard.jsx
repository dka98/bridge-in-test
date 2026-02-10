import { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { magicLinks as linksApi, reports as reportsApi } from '../api';

const FRONTEND_URL = import.meta.env.VITE_APP_URL || window.location.origin;

export default function Dashboard() {
  const { user, logout } = useAuth();
  const navigate = useNavigate();
  const [links, setLinks] = useState([]);
  const [reports, setReports] = useState([]);
  const [loading, setLoading] = useState(true);
  const [newLinkName, setNewLinkName] = useState('');
  const [error, setError] = useState('');

  useEffect(() => {
    Promise.all([linksApi.list(), reportsApi.list()])
      .then(([linksRes, reportsRes]) => {
        setLinks(linksRes.data);
        setReports(reportsRes.data);
      })
      .catch((err) => setError(err.message))
      .finally(() => setLoading(false));
  }, []);

  async function createLink(e) {
    e.preventDefault();
    setError('');
    try {
      const res = await linksApi.create({ name: newLinkName || undefined });
      setLinks((prev) => [res.data, ...prev]);
      setNewLinkName('');
    } catch (err) {
      setError(err.message || 'Failed to create link');
    }
  }

  async function deleteLink(id) {
    if (!confirm('Delete this link? Reports will remain.')) return;
    try {
      await linksApi.delete(id);
      setLinks((prev) => prev.filter((l) => l.id !== id));
    } catch (err) {
      setError(err.message);
    }
  }

  async function updateReportStatus(reportId, status) {
    try {
      await reportsApi.updateStatus(reportId, status);
      setReports((prev) =>
        prev.map((r) => (r.id === reportId ? { ...r, status } : r))
      );
    } catch (err) {
      setError(err.message);
    }
  }

  function reportUrl(token) {
    return `${FRONTEND_URL}/report/${token}`;
  }

  function copyUrl(token) {
    navigator.clipboard.writeText(reportUrl(token));
  }

  if (!user) return null;

  return (
    <div className="relative z-10 max-w-4xl mx-auto p-6 sm:p-8">
      <header className="flex flex-wrap items-center justify-between gap-4 mb-10">
        <h1 className="text-xl font-bold tracking-tight text-white">Bridge In</h1>
        <div className="flex items-center gap-3">
          <span className="text-sm text-zinc-500">{user.name}</span>
          <button
            type="button"
            onClick={() => { logout(); navigate('/login'); }}
            className="rounded-xl border border-white/10 px-4 py-2 text-sm font-medium text-zinc-400 hover:bg-white/5 hover:text-white transition-all"
          >
            Log out
          </button>
        </div>
      </header>

      {error && (
        <div className="mb-6 rounded-xl bg-red-500/10 border border-red-500/20 px-4 py-3 text-sm text-red-400">
          {error}
        </div>
      )}

      {loading ? (
        <div className="flex items-center gap-2 text-zinc-500">
          <span className="size-4 animate-spin rounded-full border-2 border-violet-500 border-t-transparent" />
          Loading...
        </div>
      ) : (
        <>
          <section className="mb-12">
            <h2 className="text-lg font-semibold text-white mb-1">Reporting links</h2>
            <p className="text-sm text-zinc-500 mb-5">
              Share a link with employees so they can submit reports anonymously or confidentially.
            </p>
            <form onSubmit={createLink} className="flex flex-wrap gap-3 mb-5">
              <input
                type="text"
                placeholder="Link label (optional)"
                value={newLinkName}
                onChange={(e) => setNewLinkName(e.target.value)}
                className="input-modern flex-1 min-w-[200px]"
              />
              <button type="submit" className="btn-primary px-6 whitespace-nowrap">
                Create link
              </button>
            </form>
            <ul className="space-y-3">
              {links.length === 0 ? (
                <li className="glass-card py-8 text-center text-sm text-zinc-500">
                  No links yet. Create one above.
                </li>
              ) : (
                links.map((link) => (
                  <li
                    key={link.id}
                    className="glass-card flex flex-wrap items-center gap-4 p-5 transition-all hover:bg-white/[0.04]"
                  >
                    <div className="flex-1 min-w-0">
                      <p className="font-medium text-white">{link.name || 'Unnamed link'}</p>
                      <code className="block mt-1.5 text-xs text-zinc-500 break-all">
                        {reportUrl(link.token)}
                      </code>
                    </div>
                    <div className="flex gap-2">
                      <button
                        type="button"
                        onClick={() => copyUrl(link.token)}
                        className="rounded-lg border border-white/10 px-3 py-2 text-xs font-medium text-zinc-400 hover:bg-white/5 hover:text-white transition-all"
                      >
                        Copy URL
                      </button>
                      <button
                        type="button"
                        onClick={() => deleteLink(link.id)}
                        className="rounded-lg border border-red-500/30 px-3 py-2 text-xs font-medium text-red-400 hover:bg-red-500/10 transition-all"
                      >
                        Delete
                      </button>
                    </div>
                  </li>
                ))
              )}
            </ul>
          </section>

          <section>
            <h2 className="text-lg font-semibold text-white mb-5">Reports</h2>
            {reports.length === 0 ? (
              <div className="glass-card py-12 text-center text-sm text-zinc-500">
                No reports yet.
              </div>
            ) : (
              <div className="glass-card overflow-hidden">
                <div className="overflow-x-auto">
                  <table className="w-full text-sm">
                    <thead>
                      <tr className="border-b border-white/5 bg-white/[0.02]">
                        <th className="px-5 py-4 text-left font-medium text-zinc-500">Date</th>
                        <th className="px-5 py-4 text-left font-medium text-zinc-500">Subject</th>
                        <th className="px-5 py-4 text-left font-medium text-zinc-500">Link</th>
                        <th className="px-5 py-4 text-left font-medium text-zinc-500">Status</th>
                        <th className="px-5 py-4 text-left font-medium text-zinc-500">Actions</th>
                      </tr>
                    </thead>
                    <tbody>
                      {reports.map((r) => (
                        <tr key={r.id} className="border-b border-white/5 hover:bg-white/[0.02] transition-colors">
                          <td className="px-5 py-4 text-zinc-400">
                            {new Date(r.created_at).toLocaleDateString()}
                          </td>
                          <td className="px-5 py-4 text-white font-medium">{r.subject}</td>
                          <td className="px-5 py-4 text-zinc-500">{r.magic_link?.name || '—'}</td>
                          <td className="px-5 py-4">
                            <select
                              value={r.status}
                              onChange={(e) => updateReportStatus(r.id, e.target.value)}
                              className="rounded-lg border border-white/10 bg-white/5 px-2.5 py-1.5 text-xs text-zinc-300 focus:border-violet-500/50 focus:outline-none focus:ring-1 focus:ring-violet-500/30"
                            >
                              <option value="pending">Pending</option>
                              <option value="read">Read</option>
                              <option value="closed">Closed</option>
                            </select>
                          </td>
                          <td className="px-5 py-4">
                            <button
                              type="button"
                              onClick={() => navigate(`/reports/${r.id}`)}
                              className="rounded-lg border border-white/10 px-3 py-1.5 text-xs font-medium text-zinc-400 hover:bg-white/5 hover:text-white transition-all"
                            >
                              View
                            </button>
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </div>
            )}
          </section>
        </>
      )}
    </div>
  );
}
