/*
 * Tour data for the prototype, copied from docs/tours.csv.
 * In WordPress this becomes the tour post type / booking source; do not treat this file as the source of truth.
 *
 * priceBasis: null while docs/decisions.md #2 (per person vs per group) is open. Cards then show "from" only.
 * Array order = "Recommended" sort. Photo-led tours first; tours whose Bókun image is a
 *              promo graphic or collage come later until the client sends plain photos.
 * category:   the pill on the photo.
 * filters:    chip keys (shore, layover, oldcity, shopping, bosphorus, evening, multiday). "under150" is computed from price.
 * tagline:    short line from the CSV notes or the old site; client can edit it in WordPress.
 */
window.ltistTours = [
	{ slug: 'private-istanbul-highlights-tour-one-day-two-continents-european-and-asian-sides-all-must-sees', name: 'Private Istanbul Highlights Tour: One Day, Two Continents', duration: '8 hours', hours: 8, price: 540, priceBasis: null, category: 'City tour', filters: ['oldcity', 'bosphorus'], tagline: 'Old city in the morning, Çamlıca Hill by afternoon', pickup: null, img: 'highlights-two-continents', alt: 'Hagia Sophia and its minarets behind the trees of Sultanahmet Square' },
	{ slug: 'istanbul-in-a-day-private-exclusive-shore-tour-for-cruise-guests', name: 'Istanbul in a Day: Private Exclusive Shore Tour for Cruise Guests', duration: '6 hours', hours: 6, price: 540, priceBasis: null, category: 'Shore excursion', filters: ['shore', 'oldcity'], tagline: 'Met at the ship, back before all-aboard', pickup: 'Ship pickup and drop-off', img: 'shore-in-a-day', alt: 'A cruise ship arriving at the Istanbul port, seen from the quay' },
	{ slug: 'private-layover-tour-from-istanbul-airport', name: 'Private Layover Tour from Istanbul Airport', duration: '6 hours', hours: 6, price: 540, priceBasis: null, category: 'Layover', filters: ['layover', 'oldcity'], tagline: 'Out of the terminal and into the old city', pickup: 'Airport pickup and drop-off', img: 'layover', alt: 'A plane passing over Galata Tower and the Golden Horn shoreline' },
	{ slug: 'explore-the-heart-of-istanbul-full-day-private-old-city-walking-tour', name: 'Explore the Heart of Istanbul: Full-Day Private Old City Walking Tour', duration: '8 hours', hours: 8, price: 298, priceBasis: 'per group (up to 8)', category: 'Walking tour', filters: ['oldcity'], tagline: 'Hagia Sophia to the Grand Bazaar, on foot', pickup: 'Hotel pickup', img: 'old-city-walking', alt: 'Aerial view of Hagia Sophia and Sultanahmet Park with the Bosphorus behind' },
	{ slug: 'scenic-2-hour-private-yacht-tour-on-the-bosphorus', name: 'Scenic 2-Hour Private Yacht Tour on the Bosphorus', duration: '2 hours', hours: 2, price: 730, priceBasis: null, category: 'Private yacht', filters: ['bosphorus', 'evening'], tagline: 'Champagne on deck under the bridges', pickup: 'Hotel pickup', img: 'yacht-2-hour', alt: 'A private yacht on the Bosphorus at night under the lit bridge' },
	{ slug: 'istanbul-after-dark-sights-sounds-flavors', name: 'Istanbul After Dark: Sights, Sounds & Flavors', duration: '3 hours', hours: 3, price: 150, priceBasis: null, category: 'Evening', filters: ['evening'], tagline: 'The city at night, planned around what you like', pickup: null, img: 'after-dark', alt: 'Süleymaniye Mosque lit at night above restaurant boats on the Golden Horn' },
	{ slug: 'exclusive-istanbul-shopping-tour-private-vehicle-personal-comfort', name: 'Exclusive Istanbul Shopping Tour – Private Vehicle & Personal Comfort', duration: '8 hours', hours: 8, price: 490, priceBasis: null, category: 'Shopping', filters: ['shopping'], tagline: 'Boutiques, artisans and the bazaar, by private van', pickup: null, img: 'shopping-exclusive', alt: 'A woman in a long red dress on a cobbled shopping street below Galata Tower' },
	{ slug: 'timeless-istanbul-a-full-day-guided-journey-with-private-car', name: 'Timeless Istanbul: A Full-Day Guided Journey with Private Car', duration: '8 hours', hours: 8, price: 490, priceBasis: null, category: 'City tour', filters: ['oldcity'], tagline: 'Europe and Asia in a day, with your own driver', pickup: null, img: 'timeless-istanbul', alt: 'Pink tulips in front of the Blue Mosque in spring' },
	{ slug: 'private-golden-evenings-in-istanbul-a-summer-cultural-evening-tour', name: 'Private Golden Evenings in Istanbul: A Summer Cultural Evening Tour', duration: '5 hours', hours: 5, price: 490, priceBasis: null, category: 'Evening', filters: ['evening', 'oldcity'], tagline: 'Mosque interiors in the last light of summer', pickup: null, img: 'golden-evenings', alt: 'A glass of Turkish tea by the water with the Maiden\u2019s Tower behind' },
	{ slug: 'full-day-private-yacht-experience-swim-explore-princes-islands', name: 'Full-Day Private Yacht Experience – Swim & Explore Princes\u2019 Islands', duration: '8 hours', hours: 8, price: 2300, priceBasis: null, category: 'Private yacht', filters: ['bosphorus'], tagline: 'A day at sea, with swim stops off the islands', pickup: 'Hotel pickup', img: 'yacht-full-day', alt: 'A white yacht anchored in clear green water off a wooded island' },
	{ slug: 'hagia-sophia-and-blue-mosque-tour-with-skip-the-line-tickets', name: 'Hagia Sophia and Blue Mosque Tour with Skip the Line Tickets', duration: '3 hours', hours: 3, price: 79, priceBasis: null, category: 'City tour', filters: ['oldcity'], tagline: 'Two monuments, without the queue', pickup: null, img: 'hagia-sophia-blue-mosque', alt: 'A group of visitors in headscarves smiling inside the Blue Mosque' },
	{ slug: 'cultural-highlights-of-istanbul', name: 'Cultural Highlights of Istanbul', duration: '8 hours', hours: 8, price: 82, priceBasis: null, category: 'City tour', filters: ['oldcity'], tagline: 'Sultanahmet\u2019s monuments in one full day', pickup: null, img: 'cultural-highlights', alt: 'A seagull in front of Hagia Sophia and the old city ruins' },
	{ slug: 'complete-istanbul-experience-all-inclusive-no-hidden-fees', name: 'Complete Istanbul Experience: All-Inclusive, No Hidden Fees', duration: '8 hours', hours: 8, price: 174, priceBasis: null, category: 'City tour', filters: ['oldcity', 'bosphorus'], tagline: 'One price that covers the whole day', pickup: null, img: 'complete-istanbul', alt: 'Galata Tower above Karaköy and the Galata Bridge on a sunny day' },
	{ slug: 'istanbul-private-shopping-tour-with-grand-bazaar-and-spice-bazaar', name: 'Istanbul Private Shopping Tour With Grand Bazaar And Spice Bazaar', duration: '7 hours', hours: 7, price: 285, priceBasis: null, category: 'Shopping', filters: ['shopping', 'oldcity'], tagline: 'Two bazaars with someone who knows the sellers', pickup: null, img: 'shopping-bazaars', alt: 'Evil-eye charms on embroidered bags at a bazaar stall' },
	{ slug: 'istanbul-private-shore-excursion-city-highlights-by-luxury-van', name: 'Istanbul Private Shore Excursion: City Highlights by Luxury Van', duration: '7.5 hours', hours: 7.5, price: 490, priceBasis: null, category: 'Shore excursion', filters: ['shore', 'oldcity'], tagline: 'From Galataport to the old city by private van', pickup: 'Starts from Galataport', img: 'shore-galataport', alt: 'Guide holding a name sign at Galataport next to private vans' },
	{ slug: 'istanbul-airport-private-luxury-transfer-for-large-groups', name: 'Istanbul Airport Private Luxury Transfer for Large Groups', duration: '1.5 hours', hours: 1.5, price: 110, priceBasis: null, category: 'Transfer', filters: ['layover'], tagline: 'From arrivals to your hotel door, as one group', pickup: 'Airport pickup', img: 'airport-transfer', alt: 'A black Mercedes van in front of the old city, with interior photos' },
	{ slug: '3-day-vip-private-guided-tour-in-istanbul', name: '3 Day VIP Private Guided Tour in Istanbul', duration: '3 days', hours: 72, price: 990, priceBasis: null, category: 'Multi-day', filters: ['multiday', 'oldcity'], tagline: 'Three days, one guide, at your own pace', pickup: null, img: '3-day-vip', alt: 'The New Mosque and Eminönü waterfront with Turkish flags' },
	{ slug: 'discover-istanbul-in-2-days-culture-cuisine-hidden-gems', name: 'Discover Istanbul in 2 Days: Culture, Cuisine & Hidden Gems', duration: '2 days', hours: 48, price: 980, priceBasis: null, category: 'Multi-day', filters: ['multiday', 'oldcity', 'bosphorus'], tagline: 'Landmarks, neighbourhoods and ferry rides', pickup: null, img: '2-days', alt: 'A collage of Istanbul landmarks: Maiden\u2019s Tower, Ortaköy, Galata Tower and mosques' },
	{ slug: 'incredible-turkiye-in-11-days-east-meets-west-in-style', name: 'Incredible Türkiye in 11 Days: East Meets West in Style', duration: '11 days', hours: 264, price: 2668, priceBasis: null, category: 'Multi-day Türkiye', filters: ['multiday'], tagline: 'Istanbul, Cappadocia, Ephesus and the coast', pickup: null, img: 'turkiye-11-days', alt: 'A collage of Türkiye: balloons over Cappadocia, Pamukkale, Ephesus and Istanbul' },
	{ slug: 'exploring-turkiye-a-two-week-adventure-of-a-lifetime', name: 'Exploring Türkiye: A Two-Week Adventure of a Lifetime', duration: '15 days', hours: 360, price: 2668, priceBasis: null, category: 'Multi-day Türkiye', filters: ['multiday'], tagline: 'From the Bosphorus to Pamukkale\u2019s terraces', pickup: null, img: 'turkiye-2-weeks', alt: 'The Bosphorus Bridge over blue water with sailing boats' }
];

/*
 * Guides, supplied by the client (2026-12-22).
 * languages: codes; the names shown come from ltistI18n.languages (i18n.js), the same list the language switcher uses.
 * photo:     true once assets/img/guides/<id>-320|480|640.webp exist; false shows a neutral placeholder.
 * bio:       English; translations are in ltistI18n.guides.
 * Every guide leads every tour, in their own languages (client, 2026-12-22), so there is no tour list here.
 * Tours in other languages are possible too: the agency brings in a guide who speaks the language.
 * In WordPress: a guide post type (localtour-core).
 */
window.ltistGuides = [
	{
		id: 'davut-ishaki',
		name: 'Davut İshaki',
		firstName: 'Davut',
		languages: ['en', 'es', 'pt'],
		photo: true,
		bio: 'Davut was born and raised in Istanbul and studied tourist guiding at Cappadocia University. Davut guides in English, Spanish and Portuguese.'
	},
	{
		id: 'celal-akgul',
		name: 'Celal Akgül',
		firstName: 'Celal',
		languages: ['en'],
		photo: true,
		bio: 'Celal works as a professional tourist guide in Istanbul, with a history degree from Marmara University (2002) and a tourist guiding degree from Cappadocia University (2023). Celal guides in English.'
	}
];

/*
 * Company details, from the operating licence and tax certificate. Single source for the footer,
 * the terms page, the tour PDF and the TravelAgency schema (rendered by main.js).
 * The postcode is not on the documents: 34218 is the public postcode of Göztepe Mah., Bağcılar.
 * In WordPress: a settings page in localtour-core.
 */
window.ltistCompany = {
	brand: 'Local Tour Istanbul',
	legalName: 'Enes Tur Turizm ve Seyahat Acentası Ltd. Şti.',
	agencyName: 'B.A.L. TUR Turizm Seyahat Acentası',
	licence: 'A Group travel agency, TÜRSAB licence no. 1384',
	licenceNo: '1384',
	street: 'Göztepe Mah. Karanfil Cad. No: 51-53/A',
	postcode: '34218',
	district: 'Bağcılar',
	city: 'İstanbul',
	country: 'Türkiye',
	countryCode: 'TR',
	taxOffice: 'Güneşli V.D.',
	taxNo: '1270039521',
	mersis: '0127003952100011',
	phone: '+90 536 450 30 19',
	whatsapp: '905364503019',
	// Backup for when the first phone is off (client, 2026-12-22): WhatsApp and calls.
	phone2: '+90 532 325 15 57',
	whatsapp2: '905323251557',
	email: 'info@localtouristanbul.com',
	url: 'https://localtouristanbul.com',
	social: ['https://instagram.com/ramsesezar/', 'https://facebook.com/profile.php?id=61577687071787', 'https://youtube.com/@localtouristanbul']
};
