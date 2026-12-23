import { useState } from 'react'
import './finddonor.css'
import Ok from './../ok/Ok'

function FindDonor() {
	const [bloodGroup, setBloodGroup] = useState('')
	const [address, setAddress] = useState('')
	const [results, setResults] = useState([])
	const [loading, setLoading] = useState(false)
	const [requestSent, setRequestSent] = useState(false)
	const [requestingDonorId, setRequestingDonorId] = useState(null)

	const bloodGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']

	const handleSearch = async () => {
		setLoading(true)
		try {
			const res = await fetch('http://localhost/finddonor.php', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ bloodGroup, address }),
			})
			if (!res.ok) throw new Error('Network response was not ok')
			const data = await res.json()
			setResults(Array.isArray(data) ? data : [])
		} catch (err) {
			console.error('Find donor error', err)
			setResults([])
		} finally {
			setLoading(false)
		}
	}

	const handleRequest = async (donor) => {
		if (!donor.donorId) {
			alert('This donor does not have an ID.')
			return
		}

		setRequestingDonorId(donor.donorId)
		try {
			const response = await fetch('http://localhost/requestAction.php', {
				method: 'POST',
				credentials: 'include',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ donor_id: donor.donorId, status: 'pending' }),
			})
			const result = await response.json()
			if (!response.ok) throw new Error(result.message || 'Unable to send request.')
				
			alert(`Request sent to ${donor.name || 'donor'}`)
			setRequestSent(true)
		} catch (error) {
			console.error('Send request error', error)
			alert(error.message || 'Unable to send request.')
		} finally {
			setRequestingDonorId(null)
		}
	}

	return (
		<div className="finddonor-container">
			<h2>Find Donor</h2>
			{requestSent && <Ok />}

			<div className="filters">
				<select value={bloodGroup} onChange={(e) => setBloodGroup(e.target.value)}>
					<option value="">All blood groups</option>
					{bloodGroups.map((bg) => (
						<option key={bg} value={bg}>
							{bg}
						</option>
					))}
				</select>

				<input
					type="text"
					placeholder="Address (city or area)"
					value={address}
					onChange={(e) => setAddress(e.target.value)}
				/>

				<button onClick={handleSearch} disabled={loading}>
					{loading ? 'Searching...' : 'Search'}
				</button>
			</div>

			<div className="results">
				{results.length === 0 ? (
					<div className="no-results">No donors found</div>
				) : (
					<>
						<div className="result-row result-header">
							<div className="cell name"><b>Name</b></div>
							<div className="cell bg"><b>Blood Group</b></div>
							<div className="cell addr"><b>Address</b></div>
							<div className="cell contact"><b>Phone no.</b></div>
							<div className="cell action"><b>Action</b></div>
						</div>
						{results.map((d, idx) => {
						const donorId = d.id || d.donor_id || d.donorId || d.donorid || d.user_id || d.userId
						const name = d.name || d.donor_name || d.fullname || d.full_name || ''
						const bg = d.blood_group || d.bloodgroup || d.bloodGroup || ''
						const addr = d.address || d.location || d.city || ''
						const contact = d.contactno || d.phone || d.contact || d.mobile || ''
						return (
							<div className="result-row" key={idx}>
								<div className="cell name">{donorId ? `${donorId} - ${name}` : name}</div>
								<div className="cell bg">{bg}</div>
								<div className="cell addr">{addr}</div>
								<div className="cell contact">
									<span className="phone-number" tabIndex={0}>
										{contact}
									</span>
								</div>
								<div className="cell action">
									<button
										className="small-btn"
										onClick={() => handleRequest({ donorId, name, contact })}
										disabled={requestingDonorId === donorId}
									>
										{requestingDonorId === donorId ? 'Sending...' : 'Request'}
									</button>
								</div>
							</div>
						)
						})}
					</>
				)}
			</div>
		</div>
	)
}
export default FindDonor