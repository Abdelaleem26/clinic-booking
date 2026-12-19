import { useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { api } from '../api.js';
import { today } from '../labels.jsx';

export default function BookingPage() {
  const nav = useNavigate();
  const [doctors, setDoctors] = useState([]);
  const [doctorId, setDoctorId] = useState('');
  const [date, setDate] = useState('');
  const [slots, setSlots] = useState(null); // null = لسه ما اخترتش يوم
  const [time, setTime] = useState('');
  const [name, setName] = useState('');
  const [phone, setPhone] = useState('');
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    api('/doctors').then((d) => { setDoctors(d); if (d[0]) setDoctorId(d[0].id); }).catch((e) => setError(e.message));
  }, []);

  useEffect(() => {
    setTime('');
    if (!date || !doctorId) { setSlots(null); return; }
    api(`/slots?date=${date}&doctor_id=${doctorId}`)
      .then((r) => { setSlots(r.slots); setError(''); })
      .catch((e) => { setSlots([]); setError(e.message); });
  }, [date, doctorId]);

  async function submit(e) {
    e.preventDefault();
    setError('');
    setLoading(true);
    try {
      const appt = await api('/appointments', {
        method: 'POST',
        body: { doctor_id: doctorId, date, start_time: time, patient_name: name, patient_phone: phone },
      });
      nav(`/confirmation/${appt.code}`, { state: { phone } });
    } catch (err) {
      setError(err.message);
      if (date && doctorId) api(`/slots?date=${date}&doctor_id=${doctorId}`).then((r) => { setSlots(r.slots); setTime(''); }).catch(() => {});
    } finally {
      setLoading(false);
    }
  }

  const doctor = doctors.find((d) => String(d.id) === String(doctorId));

  return (
    <main className="container narrow">
      <h1>احجز موعدك</h1>
      {doctor && <p className="muted">{doctor.name}{doctor.specialty ? ` — ${doctor.specialty}` : ''}</p>}

      <form onSubmit={submit} className="card">
        {doctors.length > 1 && (
          <label>الدكتور
            <select value={doctorId} onChange={(e) => setDoctorId(e.target.value)}>
              {doctors.map((d) => <option key={d.id} value={d.id}>{d.name}</option>)}
            </select>
          </label>
        )}

        <label>١. اختار اليوم
          <input type="date" min={today()} value={date} onChange={(e) => setDate(e.target.value)} required />
        </label>

        {slots !== null && (
          <div>
            <div className="label">٢. اختار الوقت</div>
            {slots.length === 0 ? (
              <p className="muted">مفيش مواعيد متاحة في اليوم ده، جرّب يوم تاني.</p>
            ) : (
              <div className="slots">
                {slots.map((s) => (
                  <button type="button" key={s.start} className={`slot ${time === s.start ? 'active' : ''}`} onClick={() => setTime(s.start)}>
                    {s.start}
                  </button>
                ))}
              </div>
            )}
          </div>
        )}

        {time && (
          <>
            <label>٣. اسمك
              <input value={name} onChange={(e) => setName(e.target.value)} placeholder="الاسم بالكامل" required minLength={2} />
            </label>
            <label>رقم التليفون
              <input value={phone} onChange={(e) => setPhone(e.target.value)} placeholder="01012345678" inputMode="tel" required />
            </label>
            <button className="btn primary" disabled={loading}>{loading ? 'جاري الحجز…' : `٤. تأكيد الحجز الساعة ${time}`}</button>
          </>
        )}

        {error && <p className="error">{error}</p>}
      </form>

      <p className="muted small"><Link to="/login">دخول الموظفين</Link></p>
    </main>
  );
}
