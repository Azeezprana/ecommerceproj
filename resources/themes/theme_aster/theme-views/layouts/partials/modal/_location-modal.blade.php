<!-- Blinkit Style Location Popup -->
<div id="locationPopup" class="blink-overlay">

    <div class="blink-modal">

        <!-- Close Button -->
        <button class="blink-close" onclick="closeLocationPopup()">✕</button>

        <h2 class="blink-title">Choose delivery location</h2>

        <!-- Use current location -->
        <div class="blink-current-loc" onclick="useMyCurrentLocation()">
            <div class="icon">
                📍
            </div>
            <div class="text">
                <strong>Use Current Location</strong>
                <p>Detect automatically using GPS</p>
            </div>
            <div class="arrow">›</div>
        </div>

        <!-- Search Bar -->
        <div class="blink-search-box">
            <span class="search-icon">🔍</span>
            <input type="text" id="manualLocation" placeholder="Search area, street or pincode..." onkeyup="searchLocation()">
        </div>

        <!-- Suggestions Box -->
        <ul id="locationResults" class="blink-suggestion-list"></ul>

        <!-- Recent -->
        <h4 class="recent-title">Recent Searches</h4>
        <ul id="recentList" class="blink-recent-list">
            <!-- JS will load recent searches here  -->
        </ul>

    </div>

</div>
