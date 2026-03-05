(function() {
    'use strict';

    // Google Maps initialization
    function initMap() {
        var mapEl = document.getElementById('cbdas-sl-map');
        if (!mapEl || typeof google === 'undefined') return;

        var data = window.cbdasSL || {};
        var stores = data.stores || [];
        var center = data.center || { lat: 39.8283, lng: -98.5795 };
        center = { lat: parseFloat(center.lat), lng: parseFloat(center.lng) };
        var zoom = parseInt(data.zoom, 10) || 4;

        var map = new google.maps.Map(mapEl, {
            center: center,
            zoom: zoom,
            mapTypeControl: false,
            streetViewControl: false,
        });

        var bounds = new google.maps.LatLngBounds();
        var infoWindow = new google.maps.InfoWindow();

        stores.forEach(function(store) {
            var position = { lat: parseFloat(store.lat), lng: parseFloat(store.lng) };
            var marker = new google.maps.Marker({
                position: position,
                map: map,
                title: store.title,
            });

            bounds.extend(position);

            var content = '<div style="max-width:250px;">' +
                '<h3 style="margin:0 0 6px;font-size:15px;">' +
                    '<a href="' + store.url + '" style="color:#411a31;text-decoration:none;">' + store.title + '</a>' +
                '</h3>';
            if (store.address) {
                content += '<p style="margin:0 0 4px;font-size:13px;color:#555;">' +
                    store.address + ', ' + store.city + ', ' + store.state + '</p>';
            }
            if (store.phone) {
                content += '<p style="margin:0;font-size:13px;">' +
                    '<a href="tel:' + store.phone + '" style="color:#411a31;">' + store.phone + '</a></p>';
            }
            content += '</div>';

            marker.addListener('click', function() {
                infoWindow.setContent(content);
                infoWindow.open(map, marker);
            });
        });

        if (data.fitBounds && stores.length > 1) {
            map.fitBounds(bounds);
        }
    }

    // FAQ Accordion
    function initFAQ() {
        var questions = document.querySelectorAll('.cbdas-sl-faq-question');
        questions.forEach(function(btn) {
            btn.addEventListener('click', function() {
                var item = btn.closest('.cbdas-sl-faq-item');
                var isOpen = item.classList.contains('cbdas-sl-faq-open');

                // Close all
                document.querySelectorAll('.cbdas-sl-faq-item').forEach(function(el) {
                    el.classList.remove('cbdas-sl-faq-open');
                    el.querySelector('.cbdas-sl-faq-question').setAttribute('aria-expanded', 'false');
                });

                // Toggle current
                if (!isOpen) {
                    item.classList.add('cbdas-sl-faq-open');
                    btn.setAttribute('aria-expanded', 'true');
                }
            });
        });
    }

    // Autocomplete Search
    function initSearch() {
        var wrap = document.querySelector('.cbdas-sl-search-wrap');
        if (!wrap) return;

        var input = wrap.querySelector('.cbdas-sl-search-input');
        var results = wrap.querySelector('.cbdas-sl-search-results');
        var data = window.cbdasSL || {};
        var debounceTimer = null;
        var activeIndex = -1;
        var items = [];

        function closeDropdown() {
            results.innerHTML = '';
            results.style.display = 'none';
            activeIndex = -1;
            items = [];
        }

        function setActive(index) {
            items.forEach(function(el) { el.classList.remove('cbdas-sl-search-active'); });
            activeIndex = index;
            if (index >= 0 && index < items.length) {
                items[index].classList.add('cbdas-sl-search-active');
                items[index].scrollIntoView({ block: 'nearest' });
            }
        }

        function navigate(url) {
            window.location.href = url;
        }

        input.addEventListener('input', function() {
            var q = input.value.trim();

            clearTimeout(debounceTimer);

            if (q.length < 2) {
                closeDropdown();
                return;
            }

            debounceTimer = setTimeout(function() {
                var xhr = new XMLHttpRequest();
                xhr.open('GET', data.ajaxUrl + '?action=cbdas_sl_search&q=' + encodeURIComponent(q));
                xhr.onload = function() {
                    if (xhr.status !== 200) {
                        closeDropdown();
                        return;
                    }

                    var res;
                    try { res = JSON.parse(xhr.responseText); } catch(e) { closeDropdown(); return; }

                    if (!res.length) {
                        results.innerHTML = '<div class="cbdas-sl-search-empty">No results found</div>';
                        results.style.display = 'block';
                        items = [];
                        activeIndex = -1;
                        return;
                    }

                    var html = '';
                    res.forEach(function(item) {
                        html += '<div class="cbdas-sl-search-item" role="option" data-url="' + item.url + '">' +
                            '<span class="cbdas-sl-search-label">' + item.label + '</span>' +
                            '<span class="cbdas-sl-search-badge cbdas-sl-search-badge--' + item.type + '">' +
                                (item.type === 'state' ? 'State' : 'City') +
                            '</span>' +
                        '</div>';
                    });

                    results.innerHTML = html;
                    results.style.display = 'block';
                    items = Array.prototype.slice.call(results.querySelectorAll('.cbdas-sl-search-item'));
                    activeIndex = -1;

                    items.forEach(function(el) {
                        el.addEventListener('click', function() {
                            navigate(el.getAttribute('data-url'));
                        });
                    });
                };
                xhr.send();
            }, 300);
        });

        input.addEventListener('keydown', function(e) {
            if (!items.length) return;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                setActive(activeIndex < items.length - 1 ? activeIndex + 1 : 0);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                setActive(activeIndex > 0 ? activeIndex - 1 : items.length - 1);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (activeIndex >= 0 && activeIndex < items.length) {
                    navigate(items[activeIndex].getAttribute('data-url'));
                }
            } else if (e.key === 'Escape') {
                closeDropdown();
                input.blur();
            }
        });

        document.addEventListener('click', function(e) {
            if (!wrap.contains(e.target)) {
                closeDropdown();
            }
        });
    }

    // Initialize when DOM is ready
    document.addEventListener('DOMContentLoaded', function() {
        initFAQ();
        initSearch();

        // Init map after Google Maps API loads
        if (typeof google !== 'undefined' && google.maps) {
            initMap();
        } else {
            // If Google Maps script hasn't loaded yet, wait for it
            window.cbdasSLInitMap = initMap;
        }
    });

    // Fallback: Google Maps callback
    window.cbdasSLInitMap = function() {
        initMap();
    };
})();
