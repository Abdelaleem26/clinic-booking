import { useEffect, useState } from 'react';
import { Link, useLocation, useParams } from 'react-router-dom';
import { api } from '../api.js';
import { StatusBadge, shortTime } from '../labels.jsx';

const WHATSAPP = import.meta.env.VITE_CLINIC_WHATSAPP || '';

export default function ConfirmationPage() {
  const { code } = useParams();
  const location = useLocation();
  const [phone, setPhone] = useState(location.state?.phone || '');
  const [appt, setAppt] = useState(null);
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  async function load(p = phone) {
    setError('');
    try { setAppt(await api(`/my-appointments/${code}?phone=${encodeURIComponent(p)}`)); }
    catch (e) { setAppt(null); setError(e.message); }
  }

  useEffect(() => { if (phone) load(phone); /* eslint-disable-next-line */ }, []);

  async function cancel() {
    if (!window.confirm('متأكد إنك عايز تلغي الحجز؟')) return;
    setBusy(true); setError('');
    try { setAppt(await api(`/my-appointments/${code}/cancel`, { method: 'POST', body: { phone } })); }
    catch (e) { setError(e.message); }
    finally { setBusy(false); }
  }

  if (!appt) {
    return (
      <main className="container narrow">
        <h1>موعدي</h1>
        <form className="card" onSubmit={(e) => { e.preventDefault(); load(); }}>
          <p>رقم الحجز: <b className="code">{code}</b></p>
          <label>رقم التليفون اللي حجزت بيه
            <input value={phone} onChange={(e) => setPhone(e.target.value)} inputMode="tel" required />
          </label>
          <button className="btn primary">عرض الموعد</button>
          {error && <p className="error">{error}</p>}
        </form>
      </main>
    );
  }

  const message = `السلام عليكم، أنا ${appt.patient_name}. حجزت موعد رقم ${appt.code} يوم ${appt.date} الساعة ${shortTime(appt.start_time)}.`;
  const whatsappLink = `https://wa.me/${WHATSAPP}?text=${encodeURIComponent(message)}`;

  return (
    <main className="container narrow">
      <h1>{appt.status === 'cancelled' ? 'الحجز ملغي' : 'تم الحجز ✅'}</h1>
      <div className="card">
        <p className="muted">رقم الحجز</p>
        <p className="code big">{appt.code}</p>
        <dl>
          <dt>الدكتور</dt><dd>{appt.doctor?.name}</dd>
          <dt>اليوم</dt><dd>{appt.date}</dd>
          <dt>الوقت</dt><dd>{shortTime(appt.start_time)} - {shortTime(appt.end_time)}</dd>
          <dt>الاسم</dt><dd>{appt.patient_name}</dd>
          <dt>الحالة</dt><dd><StatusBadge status={appt.status} /></dd>
        </dl>
        <p className="muted small">احتفظ برقم الحجز، هتحتاجه لو عايز تشوف موعدك أو تلغيه.</p>

        {appt.status !== 'cancelled' && (
          <div className="row">
            {WHATSAPP && <a className="btn whatsapp" href={whatsappLink} target="_blank" rel="noreferrer">ابعت على واتساب</a>}
            <button className="btn danger" onClick={cancel} disabled={busy}>إلغاء الحجز</button>
          </div>
        )}
        {error && <p className="error">{error}</p>}
      </div>
      <p><Link to="/">حجز موعد جديد</Link></p>
    </main>
  );
}
