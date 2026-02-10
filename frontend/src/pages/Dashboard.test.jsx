import { describe, it, expect, vi, beforeEach } from 'vitest';
import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { MemoryRouter } from 'react-router-dom';
import Dashboard from './Dashboard';

const mockNavigate = vi.fn();
const mockLogout = vi.fn();

vi.mock('react-router-dom', async () => {
  const actual = await vi.importActual('react-router-dom');
  return {
    ...actual,
    useNavigate: () => mockNavigate,
  };
});

vi.mock('../context/AuthContext', () => ({
  useAuth: () => ({
    user: { id: 1, name: 'Jane', email: 'jane@test.com', company_id: 1 },
    logout: mockLogout,
  }),
}));

vi.mock('../api', () => ({
  magicLinks: {
    list: vi.fn(() => Promise.resolve({ data: [] })),
    create: vi.fn(() => Promise.resolve({ data: { id: 1, token: 'abc', name: 'Link 1' } })),
    delete: vi.fn(() => Promise.resolve()),
  },
  reports: {
    list: vi.fn(() => Promise.resolve({ data: [] })),
    updateStatus: vi.fn(() => Promise.resolve()),
  },
}));

const api = await import('../api');

function renderDashboard() {
  return render(
    <MemoryRouter>
      <Dashboard />
    </MemoryRouter>
  );
}

describe('Dashboard', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    api.magicLinks.list.mockResolvedValue({ data: [] });
    api.reports.list.mockResolvedValue({ data: [] });
  });

  it('renders header with user name and logout', async () => {
    renderDashboard();
    await waitFor(() => {
      expect(screen.getByText('Jane')).toBeInTheDocument();
    });
    expect(screen.getByRole('button', { name: /log out/i })).toBeInTheDocument();
  });

  it('shows reporting links section and create form', async () => {
    renderDashboard();
    await waitFor(() => {
      expect(screen.getByText(/reporting links/i)).toBeInTheDocument();
    });
    expect(screen.getByPlaceholderText(/link label/i)).toBeInTheDocument();
    expect(screen.getByRole('button', { name: /create link/i })).toBeInTheDocument();
  });

  it('shows reports section', async () => {
    renderDashboard();
    await waitFor(() => {
      expect(screen.getByText(/^reports$/i)).toBeInTheDocument();
    });
  });

  it('creates link when form is submitted', async () => {
    api.magicLinks.list.mockResolvedValueOnce({ data: [] });
    api.magicLinks.create.mockResolvedValueOnce({
      data: { id: 1, token: 'xyz', name: 'HR', company_id: 1 },
    });
    api.magicLinks.list.mockResolvedValueOnce({
      data: [{ id: 1, token: 'xyz', name: 'HR', company_id: 1 }],
    });
    const user = userEvent.setup();
    renderDashboard();
    await waitFor(() => {
      expect(screen.getByPlaceholderText(/link label/i)).toBeInTheDocument();
    });
    await user.type(screen.getByPlaceholderText(/link label/i), 'HR Channel');
    await user.click(screen.getByRole('button', { name: /create link/i }));
    await waitFor(() => {
      expect(api.magicLinks.create).toHaveBeenCalledWith({ name: 'HR Channel' });
    });
  });
});
