import { NavLink, Navigate, Outlet, useNavigate } from 'react-router-dom';
import { api, clearLogin, currentUser, isLoggedIn } from '../../api.js';

export default function AdminLayout() {
  const nav = useNavigate();
  if (!isLoggedIn()) return <Navigate to="/login" replace />;
  const user = currentUser();

  async function logout() {
    try { await api('/auth/logout', { method: 'POST' }); } catch { /* التوكن منتهي؟ مش مشكلة */ }
    clearLogin();
    nav('/login');
  }

  return (
    <div className="container">
      <header className="topbar">
        <nav>
          <NavLink to="/admin" end>الحجوزات</NavLink>
          <NavLink to="/admin/today">مواعيد النهارده</NavLink>
          <NavLink to="/admin/hours">أوقات العمل</NavLink>
        </nav>
        <div>
          <span className="muted small">{user?.name} ({user?.role === 'admin' ? 'أدمن' : 'استقبال'}) </span>
          <button className="btn small" onClick={logout}>خروج</button>
        </div>
      </header>
      <Outlet />
    </div>
  );
}
