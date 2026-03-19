// Hamburger Menu Toggle
const hamburger = document.querySelector('.hamburger');
const navLinks = document.querySelector('.nav-links');

if (hamburger && navLinks) {
    hamburger.addEventListener('click', () => {
        navLinks.classList.toggle('active');
        hamburger.classList.toggle('toggle');
    });
}

// Close mobile nav when clicking a link
document.querySelectorAll('.nav-links a').forEach(link => {
    link.addEventListener('click', () => {
        if (navLinks.classList.contains('active')) {
            navLinks.classList.remove('active');
            hamburger.classList.remove('toggle');
        }
    });
});

// Search Functionality
function filterEvents(query) {
    const cards = document.querySelectorAll('.event-card-v2');
    const normalizedQuery = query.toLowerCase().trim();
    
    cards.forEach(card => {
        const title = card.querySelector('.info-title').innerText.toLowerCase();
        const location = card.querySelector('.info-location')?.innerText.toLowerCase() || '';
        const category = card.querySelector('.info-category')?.innerText.toLowerCase() || '';
        
        if (title.includes(normalizedQuery) || location.includes(normalizedQuery) || category.includes(normalizedQuery)) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
}

// React: Quick Search Component (if root element exists)
const searchRoot = document.getElementById('event-search-root');
if (searchRoot && typeof React !== 'undefined') {
    const { useState } = React;
    
    function EventSearch() {
        const [query, setQuery] = useState('');
        
        const handleSearch = (e) => {
            const val = e.target.value;
            setQuery(val);
            filterEvents(val);
        };

        return (
            <div style={{ marginBottom: '2rem', textAlign: 'center' }}>
                <div className="form-group" style={{ maxWidth: '600px', margin: '0 auto', position: 'relative' }}>
                    <input 
                        type="text" 
                        placeholder="Search for events, locations, or categories..." 
                        value={query} 
                        onChange={handleSearch}
                        style={{ 
                            width: '100%',
                            borderRadius: '30px', 
                            padding: '15px 25px 15px 50px', 
                            border: '2px solid var(--primary-color)',
                            boxShadow: '0 10px 25px rgba(200,16,46,0.1)',
                            fontSize: '1.1rem',
                            outline: 'none'
                        }}
                    />
                    <i className="fa fa-search" style={{ position: 'absolute', left: '20px', top: '50%', transform: 'translateY(-50%)', color: 'var(--primary-color)', fontSize: '1.2rem' }}></i>
                </div>
            </div>
        );
    }

    const root = ReactDOM.createRoot(searchRoot);
    root.render(<EventSearch />);
}

// Handle non-react search input if it exists (e.g. on events.php)
const manualSearchInput = document.getElementById('event-search-input');
if (manualSearchInput) {
    manualSearchInput.addEventListener('input', (e) => {
        filterEvents(e.target.value);
    });
}


// Smooth Scroll
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth'
            });
        }
    });
});
