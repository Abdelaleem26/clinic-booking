import { Navigate, Route, Routes } from 'react-router-dom';
import BookingPage from './pages/BookingPage.jsx';
import ConfirmationPage from './pages/ConfirmationPage.jsx';
import LoginPage from './pages/LoginPage.jsx';
import AdminLayout from './pages/admin/AdminLayout.jsx';
import AppointmentsPage from './pages/admin/AppointmentsPage.jsx';
import TodayPage from './pages/admin/TodayPage.jsx';
import WorkingHoursPage from './pages/admin/WorkingHoursPage.jsx';

export default function App() {
  return (
    <Routes>
      <Route path="/" element={<BookingPage />} />
      <Route path="/confirmation/:code" element={<ConfirmationPage />} />
      <Route path="/login" element={<LoginPage />} />
      <Route path="/admin" element={<AdminLayout />}>
        <Route index element={<AppointmentsPage />} />
        <Route path="today" element={<TodayPage />} />
        <Route path="hours" element={<WorkingHoursPage />} />
      </Route>
      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  );
}
