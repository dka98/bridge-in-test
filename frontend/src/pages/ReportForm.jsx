import { useState, useEffect } from 'react';
import { useParams } from 'react-router-dom';
import { reports } from '../api';

export default function ReportForm() {
  const { token } = useParams();
  const [linkInfo, setLinkInfo] = useState(null);
  const [loading, setLoading] = useState(true);
  const [sent, setSent] = useState(false);
  const [error, setError] = useState('');
  const [form, setForm] = useState({
    subject: '',
    body: '',
    is_anonymous: true,
    reporter_email: '',
  });
  const [attachment, setAttachment] = useState(null);

  useEffect(() => {
    reports
      .linkInfo(token)
      .then((res) => setLinkInfo(res.data))
      .catch(() => setError('This link is invalid or has expired.'))
      .finally(() => setLoading(false));
  }, [token]);

  async function handleSubmit(e) {
    e.preventDefault();
    setError('');
    try {
      if (attachment) {
        const fd = new FormData();
        fd.append('token', token);
        fd.append('subject', form.subject);
        fd.append('body', form.body);
        fd.append('is_anonymous', form.is_anonymous ? '1' : '0');
        if (!form.is_anonymous && form.reporter_email) fd.append('reporter_email', form.reporter_email);
        fd.append('attachment', attachment);
        await reports.submit(fd);
      } else {
        await reports.submit({
          token,
          subject: form.subject,
          body: form.body,
          is_anonymous: form.is_anonymous,
          reporter_email: form.is_anonymous ? null : form.reporter_email,
        });
      }
      setSent(true);
    } catch (err) {
      setError(err.message || 'Failed to submit. Please try again.');
    }
  }

  if (loading) {
    return (
      <div className="relative z-10 min-h-screen flex items-center justify-center p-4">
        <div className="flex items-center gap-3 text-zinc-500">
          <span className="size-5 animate-spin rounded-full border-2 border-violet-500 border-t-transparent" />
          Loading...
        </div>
      </div>
    );
  }
  if (!linkInfo) {
    return (
      <div className="relative z-10 min-h-screen flex items-center justify-center p-4">
        <p className="text-red-400">{error}</p>
      </div>
    );
  }
  if (sent) {
    return (
      <div className="relative z-10 min-h-screen flex items-center justify-center p-4">
        <div className="glass-card w-full max-w-md p-10 text-center">
          <div className="mx-auto mb-4 flex size-14 items-center justify-center rounded-full bg-emerald-500/20">
            <svg className="size-7 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 13l4 4L19 7" />
            </svg>
          </div>
          <h1 className="text-2xl font-bold text-white">Thank you</h1>
          <p className="mt-3 text-zinc-500">
            Your report has been submitted successfully and will be reviewed by management.
          </p>
        </div>
      </div>
    );
  }

  return (
    <div className="relative z-10 min-h-screen flex items-center justify-center p-4">
      <div className="glass-card w-full max-w-lg p-8">
        <h1 className="text-xl font-bold text-white">Confidential reporting</h1>
        <p className="mt-1.5 text-zinc-400">{linkInfo.company_name}</p>
        {linkInfo.link_name && (
          <p className="mt-0.5 text-sm text-zinc-500">Channel: {linkInfo.link_name}</p>
        )}
        <form onSubmit={handleSubmit} className="mt-8 space-y-5">
          {error && (
            <div className="rounded-xl bg-red-500/10 px-4 py-3 text-sm text-red-400 border border-red-500/20">
              {error}
            </div>
          )}
          <div>
            <label className="block text-sm font-medium text-zinc-400 mb-2">Subject</label>
            <input
              type="text"
              value={form.subject}
              onChange={(e) => setForm((f) => ({ ...f, subject: e.target.value }))}
              required
              maxLength={500}
              placeholder="Brief summary"
              className="input-modern"
            />
          </div>
          <div>
            <label className="block text-sm font-medium text-zinc-400 mb-2">Your message</label>
            <textarea
              value={form.body}
              onChange={(e) => setForm((f) => ({ ...f, body: e.target.value }))}
              required
              rows={6}
              placeholder="Describe the issue, concern, or feedback..."
              className="input-modern resize-y"
            />
          </div>
          <label className="flex items-center gap-3 cursor-pointer">
            <input
              type="checkbox"
              checked={form.is_anonymous}
              onChange={(e) => setForm((f) => ({ ...f, is_anonymous: e.target.checked }))}
              className="rounded border-white/20 bg-white/5 text-violet-500 focus:ring-violet-500/50"
            />
            <span className="text-sm text-zinc-400">Submit anonymously</span>
          </label>
          {!form.is_anonymous && (
            <div>
              <label className="block text-sm font-medium text-zinc-400 mb-2">
                Your email (optional, for follow-up)
              </label>
              <input
                type="email"
                value={form.reporter_email}
                onChange={(e) => setForm((f) => ({ ...f, reporter_email: e.target.value }))}
                placeholder="email@example.com"
                className="input-modern"
              />
            </div>
          )}
          <div>
            <label className="block text-sm font-medium text-zinc-400 mb-2">
              Attachment (optional)
            </label>
            <input
              type="file"
              accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
              onChange={(e) => setAttachment(e.target.files?.[0] ?? null)}
              className="block w-full text-sm text-zinc-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-white/10 file:text-violet-300 file:font-medium"
            />
            {attachment && (
              <p className="mt-1.5 text-xs text-zinc-500">{attachment.name} (max 5 MB)</p>
            )}
          </div>
          <button type="submit" className="btn-primary w-full">
            Submit report
          </button>
        </form>
      </div>
    </div>
  );
}
