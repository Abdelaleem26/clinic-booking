import { useEffect, useState } from 'react';
import { api, currentUser } from '../../api.js';
import { dayNames, weekDays, shortTime } from '../../labels.jsx';

const warn = (n, where) =>
  n > 0 ? ` ⚠️ فيه ${n} حجز قادم ${where} لسه موجود ومحتاج تتواصل مع المرضى (راجعهم من صفحة الحجوزات).` : '';

const blank = { start_time: '10:00', end_time: '18:00', slot_minutes: 30, id: null };

export default function WorkingHoursPage() {
  const isAdmin = currentUser()?.role === 'admin';
  const [doctors, setDoctors] = useState([]);
  const [doctorId, setDoctorId] = useState('');
  const [rows, setRows] = useState({});
  const [msg, setMsg] = useState('');
  const [error, setError] = useState('');

  useEffect(() => { api('/doctors').then((d) => { setDoctors(d); if (d[0]) setDoctorId(d[0].id); }); }, []);

  useEffect(() => {
    if (!doctorId) return;
    api(`/working-hours?doctor_id=${doctorId}`).then((list) => {
      const r = {};
      weekDays.forEach((w) => { r[w] = { ...blank }; });
      list.forEach((h) => { r[h.weekday] = { id: h.id, start_time: shortTime(h.start_time), end_time: shortTime(h.end_time), slot_minutes: h.slot_minutes }; });
      setRows(r);
    }).catch((e) => setError(e.message));
  }, [doctorId]);

  const edit = (w, field, value) => setRows((r) => ({ ...r, [w]: { ...r[w], [field]: value } }));

  async function save(w) {
    setMsg(''); setError('');
    const { start_time, end_time, slot_minutes } = rows[w];
    try {
      const saved = await api('/working-hours', { method: 'POST', body: { doctor_id: doctorId, weekday: w, start_time, end_time, slot_minutes: Number(slot_minutes) } });
      edit(w, 'id', saved.id);
      setMsg(`اتحفظ يوم ${dayNames[w]} ✅` + warn(saved.affected_appointments, 'خارج الساعات الجديدة'));
    } catch (e) { setError(e.message); }
  }

  async function remove(w) {
    if (!window.confirm(`تحويل يوم ${dayNames[w]} لإجازة؟`)) return;
    setMsg(''); setError('');
    try {
      const res = await api(`/working-hours/${rows[w].id}`, { method: 'DELETE' });
      setRows((r) => ({ ...r, [w]: { ...blank } }));
      setMsg(`يوم ${dayNames[w]} بقى إجازة.` + warn(res?.affected_appointments, 'في اليوم ده'));
    } catch (e) { setError(e.message); }
  }

  return (
    <section>
      <h1>أوقات العمل</h1>
      {!isAdmin && <p className="muted">عرض فقط — التعديل للأدمن.</p>}
      {doctors.length > 1 && (
        <label>الدكتور
          <select value={doctorId} onChange={(e) => setDoctorId(e.target.value)}>
            {doctors.map((d) => <option key={d.id} value={d.id}>{d.name}</option>)}
          </select>
        </label>
      )}
      {msg && <p className="success">{msg}</p>}
      {error && <p className="error">{error}</p>}

      <div className="table-wrap">
        <table>
          <thead><tr><th>اليوم</th><th>من</th><th>إلى</th><th>مدة الجلسة (دقيقة)</th><th></th></tr></thead>
          <tbody>
            {weekDays.map((w) => rows[w] && (
              <tr key={w} className={rows[w].id ? '' : 'off'}>
                <td>{dayNames[w]} {!rows[w].id && <span className="muted small">(إجازة)</span>}</td>
                <td><input type="time" value={rows[w].start_time} disabled={!isAdmin} onChange={(e) => edit(w, 'start_time', e.target.value)} /></td>
                <td><input type="time" value={rows[w].end_time} disabled={!isAdmin} onChange={(e) => edit(w, 'end_time', e.target.value)} /></td>
                <td><input type="number" min="5" max="240" step="5" value={rows[w].slot_minutes} disabled={!isAdmin} onChange={(e) => edit(w, 'slot_minutes', e.target.value)} /></td>
                <td className="actions">
                  {isAdmin && <button className="btn small primary" onClick={() => save(w)}>{rows[w].id ? 'حفظ' : 'تفعيل اليوم'}</button>}
                  {isAdmin && rows[w].id && <button className="btn small danger" onClick={() => remove(w)}>إجازة</button>}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </section>
  );
}
