import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { api, saveLogin } from '../api.js';

export default function LoginPage() {
  const nav = useNavigate();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);

  async function submit(e) {
    e.preventDefault();
    setError(''); setLoading(true);
    try {
      saveLogin(await api('/auth/login', { method: 'POST', body: { email, password } }));
      nav('/admin');
    } catch (err) { setError(err.message); }
    finally { setLoading(false); }
  }

  return (
    <main className="container narrow">
      <h1>دخول الموظفين</h1>
      <form onSubmit={submit} className="card">
        <label>الإيميل<input type="email" value={email} onChange={(e) => setEmail(e.target.value)} required autoFocus /></label>
        <label>الباسورد<input type="password" value={password} onChange={(e) => setPassword(e.target.value)} required /></label>
        <button className="btn primary" disabled={loading}>{loading ? 'جاري الدخول…' : 'دخول'}</button>
        {error && <p className="error">{error}</p>}
      </form>
      <p className="muted small"><Link to="/">رجوع لصفحة الحجز</Link></p>
    </main>
  );
}
