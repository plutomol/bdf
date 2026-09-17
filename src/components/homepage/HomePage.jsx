import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import './home.css'
import bdfpic from '../../assets/bdfpic.jpg'

function HomePage() {
  const [userName, setUserName] = useState('')

  useEffect(() => {
    const loadUserName = async () => {
      try {
        const response = await fetch('http://localhost/home.php', {
          credentials: 'include',
        })
        const result = await response.json()

        if (!response.ok) {
          throw new Error(result.message || 'Unable to load user name.')
        }

        setUserName(result.name || '')
      } catch (error) {
        console.error('Load user name error', error)
      }
    }

    loadUserName()
  }, [])

  return (
    <div className="home-page">
      <nav className="navbar">
        <div className="nav-left">BDF</div>
        <div className="nav-right">
          <a href="#about">About Us</a>
          <a href="#contact">Contact Us</a>
          <Link to="/profile">Profile</Link>
        </div>
      </nav>

      <div className="hero-section">
        <div className="hero-left">
          <h1>Blood Donor Finder</h1>
          {userName && <p className="success">Hello, {userName}!</p>}
          <div className="buttons">
            <Link to="/finddonor"><button>Find Donors</button></Link>
            <Link to="/lookcampaign"><button>Look Campaigns</button></Link>
          </div>
        </div>

        <div className="hero-right">
          <img src={bdfpic} alt="Online blood donation" />
        </div>
      </div>

      <section id="about" className="info-section">
        <h2>About Us</h2>
        <p>We help connect blood donors and recipients quickly and easily through a simple online platform.</p>
      </section>

      <section id="contact" className="info-section">
        <h2>Contact Us</h2>
        <p>Have questions? Reach out to our team anytime.</p>
        <form className="contact-form">
          <input type="text" placeholder="Your Name" />
          <input type="email" placeholder="Your Email" />
          <textarea placeholder="Your Message"></textarea>
          <button type="submit">Send</button>
        </form>
      </section>

      <footer className="footer">
        <p><a href="#about">About Us</a></p>
        <p><a href="#contact">Contact Us</a></p>
        <p>© 2026 BDF. All rights reserved.</p>
      </footer>
    </div>
  )
}

export default HomePage
