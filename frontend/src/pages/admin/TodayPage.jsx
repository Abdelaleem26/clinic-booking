import { useEffect, useState } from 'react';
import { api } from '../../api.js';
import { StatusBadge } from '../../labels.jsx';

export default function TodayPage() {
  const [data, setData] = useState(null);
  const [error, setError] = useState('');

  const load = () => api('/dashboard/today').then(setData).catch((e) => setError(e.message));
  useEffect(() => { load(); const t = setInterval(load, 60000); return () => clearInterval(t); }, []);

  async function setStatus(id, status) {
    try { await api(`/appointments/${id}/status`, { method: 'PATCH', body: { status } }); load(); }
    catch (e) { setError(e.message); }
  }

  if (!data) return <p>{error || 'جاري التحميل…'}</p>;

  return (
    <section>
      <h1>مواعيد النهارده <span className="muted small">{data.date}</span></h1>
      {error && <p className="error">{error}</p>}
      {data.doctors.map(({ doctor, slots }) => (
        <div className="card" key={doctor.id}>
          <h2>{doctor.name}</h2>
          {slots.length === 0 && <p className="muted">الدكتور مش شغال النهارده.</p>}
          <ul className="timeline">
            {slots.map((s) => (
              <li key={s.start} className={`${s.appointment ? 'booked' : 'free'} ${s.is_past ? 'past' : ''}`}>
                <span className="time">{s.start} - {s.end}</span>
                {s.outside_hours && <span className="badge pending">بره ساعات العمل الحالية</span>}
                {s.appointment ? (
                  <span className="grow">
                    {s.appointment.patient_name} <span dir="ltr" className="muted small">{s.appointment.patient_phone}</span>{' '}
                    <StatusBadge status={s.appointment.status} />
                  </span>
                ) : <span className="grow muted">فاضي</span>}
                {s.appointment?.status === 'pending' && <button className="btn small primary" onClick={() => setStatus(s.appointment.id, 'confirmed')}>موافقة</button>}
                {s.appointment && <button className="btn small danger" onClick={() => window.confirm('إلغاء الحجز؟') && setStatus(s.appointment.id, 'cancelled')}>إلغاء</button>}
              </li>
            ))}
          </ul>
        </div>
      ))}
    </section>
  );
}
