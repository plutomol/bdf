import { Navigate, Route, Routes } from 'react-router-dom'
import LoginPage from './components/login/LoginPage.jsx'
import Register from './components/login/Register.jsx'
import HomePage from './components/homepage/HomePage.jsx'
import Profile from './components/profile/Profile.jsx'
import FindDonor from './components/finddonor/finddonor.jsx'
import Requests from './components/requests/Requests.jsx'
import LookCampaign from './components/lookcampign/Lookcampaign.jsx'

function ProtectedRoute({ children }) {
  const isLoggedIn = typeof window !== 'undefined' && localStorage.getItem('isLoggedIn') === 'true'

  return isLoggedIn ? children : <Navigate to="/login" replace />
}

function App() {
  return (
    <Routes>
      <Route path="/" element={<Navigate to="/login" replace />} />
      <Route path="/login" element={<LoginPage />} />
      <Route path="/register" element={<Register />} />
      <Route
        path="/home"
        element={
          <ProtectedRoute>
            <HomePage />
          </ProtectedRoute>
        }
      />
      <Route
        path="/profile"
        element={
          <ProtectedRoute>
            <Profile />
          </ProtectedRoute>
        }
      />
           <Route
        path="/finddonor"
        element={
          <ProtectedRoute>
            <FindDonor />
          </ProtectedRoute>
        }
      />
          <Route
            path="/requests"
            element={
              <ProtectedRoute>
                <Requests />
              </ProtectedRoute>
            }
          />
          <Route
            path="/lookcampaign"
            element={
              <ProtectedRoute>
                <LookCampaign />
              </ProtectedRoute>
            }
          />
    </Routes>
  )
}

export default App
