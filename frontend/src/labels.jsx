export const statusText = { pending: 'في الانتظار', confirmed: 'مؤكد', cancelled: 'ملغي' };
export const dayNames = { 0: 'الأحد', 1: 'الإثنين', 2: 'الثلاثاء', 3: 'الأربعاء', 4: 'الخميس', 5: 'الجمعة', 6: 'السبت' };
export const weekDays = [6, 0, 1, 2, 3, 4, 5]; // الأسبوع يبدأ السبت
export const today = () => new Date().toLocaleDateString('en-CA'); // YYYY-MM-DD بتوقيت الجهاز
export const shortTime = (t) => (t || '').slice(0, 5);

export function StatusBadge({ status }) {
  return <span className={`badge ${status}`}>{statusText[status] || status}</span>;
}
