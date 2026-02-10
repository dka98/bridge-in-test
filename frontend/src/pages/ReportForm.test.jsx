import { describe, it, expect, vi, beforeEach } from 'vitest';
import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { MemoryRouter, Route, Routes } from 'react-router-dom';
import ReportForm from './ReportForm';

vi.mock('../api', () => ({
  reports: {
    linkInfo: vi.fn(),
    submit: vi.fn(),
  },
}));

const api = await import('../api');

function renderReportForm(token = 'valid-token-123') {
  return render(
    <MemoryRouter initialEntries={[`/report/${token}`]}>
      <Routes>
        <Route path="/report/:token" element={<ReportForm />} />
      </Routes>
    </MemoryRouter>
  );
}

describe('ReportForm', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('shows loading initially', () => {
    api.reports.linkInfo.mockImplementation(() => new Promise(() => {}));
    renderReportForm();
    expect(screen.getByText(/loading/i)).toBeInTheDocument();
  });

  it('shows error when link is invalid', async () => {
    api.reports.linkInfo.mockRejectedValueOnce(new Error('Not found'));
    renderReportForm('invalid');
    await waitFor(() => {
      expect(screen.getByText(/invalid or has expired/i)).toBeInTheDocument();
    });
  });

  it('renders form when link is valid', async () => {
    api.reports.linkInfo.mockResolvedValueOnce({
      data: { company_name: 'Acme Corp', link_name: 'HR' },
    });
    renderReportForm();
    await waitFor(() => {
      expect(screen.getByText(/confidential reporting/i)).toBeInTheDocument();
    });
    expect(screen.getByText(/Acme Corp/)).toBeInTheDocument();
    expect(screen.getByPlaceholderText(/brief summary/i)).toBeInTheDocument();
    expect(screen.getByPlaceholderText(/describe the issue/i)).toBeInTheDocument();
    expect(screen.getByRole('checkbox', { name: /submit anonymously/i })).toBeInTheDocument();
    expect(screen.getByRole('button', { name: /submit report/i })).toBeInTheDocument();
  });

  it('shows thank you after successful submit', async () => {
    api.reports.linkInfo.mockResolvedValueOnce({
      data: { company_name: 'Acme', link_name: null },
    });
    api.reports.submit.mockResolvedValueOnce({});
    const user = userEvent.setup();
    renderReportForm();
    await waitFor(() => {
      expect(screen.getByRole('button', { name: /submit report/i })).toBeInTheDocument();
    });
    await user.type(screen.getByPlaceholderText(/brief summary/i), 'Safety issue');
    await user.type(screen.getByPlaceholderText(/describe the issue/i), 'Details here');
    await user.click(screen.getByRole('button', { name: /submit report/i }));

    await waitFor(() => {
      expect(screen.getByText(/thank you/i)).toBeInTheDocument();
      expect(screen.getByText(/submitted successfully/i)).toBeInTheDocument();
    });
  });
});
