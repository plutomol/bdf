import { useEffect, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import avatar from '../../assets/pp.jpg'
import './profile.css'

function Profile() {
  const [user, setUser] = useState(null)
  const [message, setMessage] = useState('Loading profile...')
  const [activeDonor, setActiveDonor] = useState(false)
  const [isStatusLoaded, setIsStatusLoaded] = useState(false)
  const [statusMessage, setStatusMessage] = useState('Loading donor status...')
  const [isUpdatingStatus, setIsUpdatingStatus] = useState(false)
  const navigate = useNavigate()

  const handleActiveDonorStatus = async () => {
    setIsUpdatingStatus(true)
    setStatusMessage('Updating donor status...')

    try {
      const response = await fetch('http://localhost/activeDonorToggleAction.php', {
        method: 'POST',
        credentials: 'include',
      })
      const result = await response.json()

      if (!response.ok) {
        throw new Error(result.message || 'Unable to update donor status.')
      }

      setActiveDonor(result.active_donor === true)
      setStatusMessage('')
    } catch (error) {
      console.error(error)
      setStatusMessage(error.message || 'Unable to update donor status.')
    } finally {
      setIsUpdatingStatus(false)
    }
  }

  const handleLogout = async () => {
    try {
      await fetch('http://localhost/logout.php', {
        method: 'POST',
        credentials: 'include',
      })
    } catch (error) {
      console.error(error)
    } finally {
      localStorage.clear()
      navigate('/login', { replace: true })
    }
  }

  useEffect(() => {
    const loadProfile = async () => {
      try {
        const response = await fetch('http://localhost/profile.php', {
          credentials: 'include',
        })
        const result = await response.json()

        if (!response.ok) {
          throw new Error(result.message || 'Unable to load profile.')
        }

          setUser(result.user)
        setMessage('')
      } catch (error) {
        console.error(error)
        setMessage(error.message || 'Unable to load profile.')
      }
    }

    loadProfile()
  }, [])

  useEffect(() => {
    const loadActiveDonorStatus = async () => {
      try {
        const response = await fetch('http://localhost/activeDonorStatus.php', {
          credentials: 'include',
        })
        const result = await response.json()

        if (!response.ok) {
          throw new Error(result.message || 'Unable to load donor status.')
        }

        setActiveDonor(result.active_donor === true)
        setIsStatusLoaded(true)
        setStatusMessage('')
      } catch (error) {
        console.error(error)
        setStatusMessage(error.message || 'Unable to load donor status.')
      }
    }

    loadActiveDonorStatus()
  }, [])

  return (
    <div className="profile-container">
      <h2>Profile</h2>
      {message && <p>{message}</p>}
      {user && (
        <div className="profile-details">
          <img className="profile-avatar" src={avatar} alt="Profile" />
          <p className="profile-name">{user.name}</p>
          <p className="profile-email">{user.email}</p>
          <button
            className={`active-donor-toggle ${activeDonor ? 'active' : ''}`}
            type="button"
            onClick={handleActiveDonorStatus}
            disabled={!isStatusLoaded || isUpdatingStatus}
          >
            Active donor status: {activeDonor ? 'ON' : 'OFF'}
          </button>
          {statusMessage && <p className="status-message">{statusMessage}</p>}
        </div>
      )}
      <Link className="profile-back-link" to="/home">Back to Home</Link>
      <Link className="profile-requests-button" to="/requests">
        Manage My requests
      </Link>
      <button className="profile-logout-button" type="button" onClick={handleLogout}>
        Logout
      </button>
    </div>
  )
}

export default Profile
