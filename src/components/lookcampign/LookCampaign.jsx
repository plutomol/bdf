import { useEffect, useState } from 'react'
import './lookcampaign.css'

const campaignEndpoint = 'http://localhost/campaign.php'

function LookCampaign() {
	const [campaigns, setCampaigns] = useState([])
	const [message, setMessage] = useState('Loading campaigns...')

	useEffect(() => {
		const loadCampaigns = async () => {
			try {
				const response = await fetch(campaignEndpoint, { credentials: 'include' })
				const result = await response.json()

				if (!response.ok) {
					throw new Error(result.message || 'Unable to load campaigns.')
				}

				setCampaigns(Array.isArray(result.campaigns) ? result.campaigns : [])
				setMessage('')
			} catch (error) {
				console.error('Load campaigns error', error)
				setMessage(error.message || 'Unable to load campaigns.')
			}
		}

		loadCampaigns()
	}, [])

	return (
		<main className="campaign-container">
			<h1>Blood Donation Campaigns</h1>
			{message ? (
				<p className="campaign-message">{message}</p>
			) : campaigns.length === 0 ? (
				<p className="campaign-message">No campaigns found.</p>
			) : (
				<div className="campaign-table-wrap">
					<table className="campaign-table">
						<thead>
							<tr>
								<th>Campaign ID</th>
								<th>Campaign name</th>
								<th>Description</th>
								<th>Location</th>
								<th>Organizer</th>
								<th>Campaign date</th>
								<th>Status</th>
							</tr>
						</thead>
						<tbody>
							{campaigns.map((campaign) => (
								<tr key={campaign.campaign_id}>
									<td>{campaign.campaign_id}</td>
									<td>{campaign.campaign_name}</td>
									<td>{campaign.description}</td>
									<td>{campaign.location}</td>
									<td>{campaign.organizer}</td>
									<td>{campaign.campaign_date}</td>
									<td>{campaign.status}</td>
								</tr>
							))}
						</tbody>
					</table>
				</div>
			)}
		</main>
	)
}

export default LookCampaign
