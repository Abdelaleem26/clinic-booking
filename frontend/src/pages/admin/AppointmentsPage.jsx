import { useCallback, useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { api, clearLogin } from '../../api.js';
import { statusText, StatusBadge, shortTime } from '../../labels.jsx';

export default function AppointmentsPage() {
  const nav = useNavigate();
  const [date, setDate] = useState('');
  const [status, setStatus] = useState('');
  const [rows, setRows] = useState([]);
  const [error, setError] = useState('');

  const load = useCallback(async () => {
    const qs = new URLSearchParams();
    if (date) qs.set('date', date);
    if (status) qs.set('status', status);
    try { setRows((await api(`/appointments?${qs}`)).data); setError(''); }
    catch (e) {
      if (e.status === 401) { clearLogin(); nav('/login'); } else setError(e.message);
    }
  }, [date, status, nav]);

  useEffect(() => { load(); }, [load]);

  async function changeStatus(id, next) {
    try { await api(`/appointments/${id}/status`, { method: 'PATCH', body: { status: next } }); load(); }
    catch (e) { setError(e.message); }
  }

  return (
    <section>
      <h1>الحجوزات</h1>
      <div className="filters card">
        <label>التاريخ<input type="date" value={date} onChange={(e) => setDate(e.target.value)} /></label>
        <label>الحالة
          <select value={status} onChange={(e) => setStatus(e.target.value)}>
            <option value="">الكل</option>
            {Object.entries(statusText).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
          </select>
        </label>
        <button className="btn small" onClick={() => { setDate(''); setStatus(''); }}>مسح الفلتر</button>
      </div>
      {error && <p className="error">{error}</p>}

      <div className="table-wrap">
        <table>
          <thead><tr><th>رقم الحجز</th><th>المريض</th><th>التليفون</th><th>التاريخ</th><th>الوقت</th><th>الحالة</th><th></th></tr></thead>
          <tbody>
            {rows.length === 0 && <tr><td colSpan="7" className="muted center">مفيش حجوزات.</td></tr>}
            {rows.map((a) => (
              <tr key={a.id}>
                <td className="code">{a.code}</td>
                <td>{a.patient_name}</td>
                <td dir="ltr">{a.patient_phone}</td>
                <td>{a.date}</td>
                <td>{shortTime(a.start_time)}</td>
                <td><StatusBadge status={a.status} /></td>
                <td className="actions">
                  {a.status === 'pending' && <button className="btn small primary" onClick={() => changeStatus(a.id, 'confirmed')}>موافقة</button>}
                  {a.status !== 'cancelled' && <button className="btn small danger" onClick={() => window.confirm('إلغاء الحجز؟') && changeStatus(a.id, 'cancelled')}>إلغاء</button>}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </section>
  );
}
