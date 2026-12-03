<h2><i class="fa fa-wifi"></i> <span data-i18n="wifi.wifiinfo"></span></h2>
<div id="wifi-content"></div>

<div id="wifi-msg" data-i18n="listing.loading" class="col-lg-12 text-center"></div>

<style>
.tooltip-inner {
    max-width: 300px;
    text-align: left;
    white-space: normal;
}
.tooltip.top {
    margin-top: -5px;
}
</style>

<script>
$(document).on('appReady', function(){
    // Lazy pane id is wifi-tab; content host is wifi-content (no nested duplicate id).
    const $wifiPane = $('#wifi-tab');
    if ($wifiPane.data('mrWifiTabReady')) {
        return;
    }
    $wifiPane.data('mrWifiTabReady', true);

    // Cache jQuery selectors and i18n calls
    const $wifiMsg = $('#wifi-msg');
    const $wifiCnt = $('#wifi-cnt');
    const $wifiContent = $('#wifi-content');
    const $machineHostname = $('.machine-hostname').parent().parent().parent();
    const t = i18n.t; // Cache translation function
    const knownNetworkCols = ['ssid', 'security_type', 'private_mac_address', 'private_mac_mode_user',
        'last_connected_system', 'last_connected_user', 'last_discovered_at', 'channel',
        'personal_hotspot', 'autojoin_disabled', 'possibly_hidden_network', 'captive',
        'passpoint', 'roaming_profile_type', 'add_reason', 'temporarily_disabled',
        'standalone_6g', 'bssid_list'];

    // Client-sourced Wi-Fi strings (SSID, BSSID, etc.) must never go into HTML raw.
    function escapeHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // Apple / older clients may store the literal "<redacted>" placeholder — never show it.
    function usableWifiField(val) {
        if (val == null || val === '') {
            return '';
        }
        const text = String(val).trim();
        if (!text || text.toLowerCase() === '<redacted>' || text.toLowerCase() === 'redacted') {
            return '';
        }
        return text;
    }

    // Do not claim from-tab until AJAX applies the final badge — prefetch may show SNR meanwhile.

    // Create table templates once
    const tableTemplate = $('<table style="width: 450px;">').addClass('table table-striped table-condensed');
    const knownNetworksTemplate = `
        <div id="wifi_known_networks-table-view" class="row" style="padding: 0 15px;">
            <h4>${t('wifi.known_networks')}</h4>
            <table class="table table-striped table-condensed table-bordered" id="wifi_known_networks-table">
                <thead>
                    <tr>
                        ${knownNetworkCols.map(col => `<th data-colname="wifi.${col}">${t('wifi.' + col)}</th>`).join('')}
                    </tr>
                </thead>
                <tbody>
                    <tr><td data-i18n="listing.loading" colspan="18" class="dataTables_empty"></td></tr>
                </tbody>
            </table>
        </div>`;

    // Just load WiFi data directly, no need to fetch aliases separately
    loadWifiData();
    
    // Function to load and process WiFi data
    function loadWifiData() {
        const url = appUrl + '/module/wifi/get_tab_data/' + serialNumber;
        
        $.ajax({
            url: url,
            dataType: 'json',
            timeout: 10000,
            success: function(data) {
                // Extract data from msg wrapper if present
                if (data && data.msg) {
                    data = data.msg;
                }
                
                if (!data || !data.length) {
                    $wifiMsg.text(t('no_data'));
                    $wifiCnt.empty().hide()
                        .removeClass('alert-danger alert-warning alert-info alert-success')
                    return;
                }
                
                processWifiData(data);
            },
            error: function(xhr, status, error) {
                // Fail ≠ offline: show ? so transient errors don't wipe a good prefetch.
                $wifiMsg.text(t('error_loading'));
                $wifiCnt
                    .text('?')
                    .removeClass('alert-danger alert-warning alert-info alert-success')
                    .addClass('alert-warning')
                    
                    .css('display', '');
            }
        });
    }

    // Known-networks DataTable is heavy; Summary only needs SSID/BSSID. Build the
    // table when the Wi-Fi pane is shown (preload still fills Summary hostname).
    function initKnownNetworksTable(knownNetworks) {
        if (!knownNetworks || !$wifiContent.length) {
            return;
        }
        if ($('#wifi_known_networks-table-view').length) {
            return;
        }
        if ($.fn.dataTable && $.fn.dataTable.isDataTable('#wifi_known_networks-table')) {
            return;
        }

        let rows;
        try {
            rows = JSON.parse(knownNetworks);
        } catch (err) {
            return;
        }
        if (!$.isArray(rows)) {
            return;
        }

        $wifiContent.append(knownNetworksTemplate);

        const dateFormatter = date => `<span title="${escapeHtml(moment(date).fromNow())}">${escapeHtml(moment(date).format('llll'))}</span>`;
        const boolFormatter = val => val == '1' ? t('yes') : (val === '0' ? t('no') : '');

        $('#wifi_known_networks-table').DataTable({
            data: rows,
            order: [[0, 'asc']],
            autoWidth: false,
            columns: knownNetworkCols.map(col => ({
                data: col,
                render: $.fn.dataTable.render.text()
            })),
            createdRow: function(nRow, aData, iDataIndex) {
                // Format dates
                [4, 5, 6].forEach(index => {
                    const $cell = $('td:eq(' + index + ')', nRow);
                    const timestamp = parseInt($cell.text(), 10);
                    $cell.html(!isNaN(timestamp) ? dateFormatter(new Date(timestamp * 1000)) : '');
                });

                // Format booleans
                [8, 9, 10, 11, 12, 15, 16].forEach(index => {
                    const $cell = $('td:eq(' + index + ')', nRow);
                    $cell.text(boolFormatter($cell.text()));
                });
            }
        });
    }

    function scheduleKnownNetworks(knownNetworks) {
        if (!knownNetworks || !(knownNetworks.includes(', "last_connected_user": "') ||
            knownNetworks.includes(', "private_mac_address": "'))) {
            return;
        }
        if ($wifiPane.hasClass('active')) {
            initKnownNetworksTable(knownNetworks);
            return;
        }
        $wifiPane.data('mrKnownNetworksJson', knownNetworks);
        $(document).off('shown.bs.tab.mrWifiKnownNetworks')
            .on('shown.bs.tab.mrWifiKnownNetworks', 'a[data-toggle="tab"]', function(e) {
                const href = $(e.target).closest('a').attr('href');
                if (href !== '#wifi-tab') {
                    return;
                }
                const pending = $wifiPane.data('mrKnownNetworksJson');
                if (!pending) {
                    return;
                }
                $wifiPane.removeData('mrKnownNetworksJson');
                $(document).off('shown.bs.tab.mrWifiKnownNetworks');
                initKnownNetworksTable(pending);
            });
    }
    
    // MCS value explanations mapping
    const mcsExplanations = {
        0: "Very low speed / Very robust",
        1: "Low speed / Robust",
        2: "Low-moderate speed / Fair",
        3: "Medium speed / Moderate",
        4: "Medium-high speed / Good",
        5: "High speed / Good",
        6: "High speed / Good-very good",
        7: "High speed / Very good",
        8: "Very high speed / Excellent",
        9: "Very high speed / Excellent",
        10: "Ultra high speed / Excellent",
        11: "Maximum speed / Excellent",
        12: "Robust mode (DCM) / Lower speed",
        13: "Robust mode (DCM) / Lower speed",
        14: "Robust mode (DCM) / Lower-moderate speed",
        15: "Robust mode (DCM) / Medium speed",
        16: "Robust mode (DCM) / Medium-high speed",
        17: "Robust mode (DCM) / High speed",
        18: "Robust mode (DCM) / High speed",
        19: "Robust mode (DCM) / High-very high speed",
        20: "Robust mode (DCM) / Very high speed",
        21: "Robust mode (DCM) / Very high speed",
        22: "Robust mode (DCM) / Ultra high speed",
        23: "Robust mode (DCM) / Maximum speed"
    };

    // Function to process WiFi data
    function processWifiData(data) {
        const state = data[0].state;
        if (state === 'no wifi') {
            $wifiMsg.text(t('wifi.no_wifi_client_tab'));
            $wifiCnt.empty().hide()
                .removeClass('alert-danger alert-warning alert-info alert-success')
            return;
        } 
        if (state === 'off') {
            $wifiMsg.text(t('wifi.off_client_tab'));
            $wifiCnt
                .text(t('off'))
                .removeClass('alert-danger alert-info alert-success alert-warning')
                .addClass('alert-warning')
                .css('display', '')
            return;
        }

        // Process main wifi data
        $wifiMsg.empty();
        
        // Update wifiCnt to show SNR if available
        if (data[0].snr !== null || (data[0].agrctlrssi !== null && data[0].agrctlnoise !== null)) {
            const snrValue = data[0].snr !== null ? data[0].snr : (data[0].agrctlrssi - data[0].agrctlnoise);
            let snrClass = '';
            if (snrValue < 20) {
                snrClass = 'alert-danger';
            } else if (snrValue < 25) {
                snrClass = 'alert-warning';
            } else if (snrValue < 30) {
                snrClass = 'alert-info';
            } else {
                snrClass = 'alert-success';
            }
            $wifiCnt
                .text(`${snrValue} dB`)
                .removeClass('alert-danger alert-warning alert-info alert-success')
                .addClass(snrClass)
                .css('display', '')
        } else {
            $wifiCnt
                .text(t('on'))
                .removeClass('alert-danger alert-warning alert-info')
                .addClass('alert-success')
                .css('display', '')
        }

        const skipThese = new Set(['id', 'serial_number', 'known_networks', 'timestamp']);
        const rows = [];
        const hasWiFi = $machineHostname.text().includes("Wi-Fi");
        const hostnameRows = [];
        
        // Store timestamp for later
        const timestamp = data[0].timestamp;
        
        // First handle SSID, BSSID alias, and BSSID in the correct order
        $.each(data, function(i, d) {
            // SSID should be first (skip Apple "<redacted>" placeholders)
            const ssid = usableWifiField(d.ssid);
            if (ssid) {
                rows.push(`<tr><th>${escapeHtml(t('wifi.ssid'))}</th><td>${escapeHtml(ssid)}</td></tr>`);
                if (hasWiFi) {
                    hostnameRows.push(`<tr><th>Wi-Fi ${escapeHtml(t('wifi.ssid'))}</th><td>${escapeHtml(ssid)}</td></tr>`);
                }
            }
            
            // Then BSSID alias if it exists
            const bssidAlias = usableWifiField(d.bssid_alias);
            if (bssidAlias) {
                rows.push(`<tr><th>${escapeHtml(t('wifi.bssid_alias'))}</th><td>${escapeHtml(bssidAlias)}</td></tr>`);
                if (hasWiFi) {
                    hostnameRows.push(`<tr><th>Wi-Fi ${escapeHtml(t('wifi.bssid_alias'))}</th><td>${escapeHtml(bssidAlias)}</td></tr>`);
                }
            }
            
            // Then BSSID
            const bssid = usableWifiField(d.bssid);
            if (bssid) {
                const bssidDisp = bssid.toUpperCase();
                rows.push(`<tr><th>${escapeHtml(t('wifi.bssid'))}</th><td>${escapeHtml(bssidDisp)}</td></tr>`);
                if (hasWiFi) {
                    hostnameRows.push(`<tr><th>Wi-Fi ${escapeHtml(t('wifi.bssid'))}</th><td>${escapeHtml(bssidDisp)}</td></tr>`);
                }
            }
        });
        
        // Then process the rest of the properties
        $.each(data, function(i, d){
            for (const [prop, value] of Object.entries(d)) {
                // Skip already processed properties
                if (skipThese.has(prop) || prop === 'bssid' || prop === 'bssid_alias' || prop === 'ssid' || 
                   ((value === '' || value === null || value === "{}") && value !== "0")) {
                    continue;
                }

                let row;
                const th = escapeHtml(t('wifi.' + prop));
                switch(prop) {
                    case 'snr': {
                        const snrValue = value !== null ? value : d.agrctlrssi - d.agrctlnoise;
                        let labelClass = '';
                        if (snrValue < 20) {
                            labelClass = 'danger';
                        } else if (snrValue < 25) {
                            labelClass = 'warning';
                        } else if (snrValue < 30) {
                            labelClass = 'info';
                        } else {
                            labelClass = 'success';
                        }
                        row = `<tr><th>${th}</th><td><span class="label label-${labelClass}" data-toggle="tooltip" data-placement="top" title="${escapeHtml(t('wifi.snr_detail'))}">${escapeHtml(snrValue)} dB</span></td></tr>`;
                        break;
                    }
                    case 'lasttxrate':
                    case 'maxrate':
                        row = `<tr><th>${th}</th><td><span data-toggle="tooltip" data-placement="top" title="${escapeHtml(value * 0.125)} MB/sec">${escapeHtml(value)} Mbps</span></td></tr>`;
                        break;
                    case 'agrctlrssi':
                        row = `<tr><th>${th}</th><td><span data-toggle="tooltip" data-placement="top" title="${escapeHtml(t('wifi.rssi_detail'))}">${escapeHtml(value)} dB</span></td></tr>`;
                        break;
                    case 'agrctlnoise':
                        row = `<tr><th>${th}</th><td><span data-toggle="tooltip" data-placement="top" title="${escapeHtml(t('wifi.noise_detail'))}">${escapeHtml(value)} dB</span></td></tr>`;
                        break;
                    case 'state': {
                        let labelClass = '';
                        if (value === 'running') {
                            labelClass = 'success';
                        } else if (value === 'off' || value === 'no wifi') {
                            labelClass = 'warning';
                        } else {
                            labelClass = 'warning';
                        }
                        row = `<tr><th>${th}</th><td><span class="label label-${labelClass}">${escapeHtml(t('wifi.' + value))}</span></td></tr>`;
                        break;
                    }
                    case 'link_auth':
                        if (String(value).includes("-")) {
                            row = `<tr><th>${th}</th><td>${escapeHtml(t('wifi.' + value))}</td></tr>`;
                        }
                        break;
                    case 'x802_11_auth':
                        if (value === 'open') {
                            row = `<tr><th>${th}</th><td>${escapeHtml(t('wifi.open'))}</td></tr>`;
                        }
                        break;
                    case 'op_mode':
                        if (String(value).includes("station")) {
                            row = `<tr><th>${th}</th><td>${escapeHtml(t('wifi.station'))}</td></tr>`;
                        }
                        break;
                    case 'mcs':
                        const mcsExplanation = mcsExplanations[value] || '';
                        row = `<tr><th>${th}</th><td><span data-toggle="tooltip" data-placement="top" title="${escapeHtml(mcsExplanation)}">${escapeHtml(value)}</span></td></tr>`;
                        break;
                    default:
                        row = `<tr><th style="width: 200px;">${th}</th><td style="max-width: 500px;">${escapeHtml(value)}</td></tr>`;
                }
                if (row) rows.push(row);
            }
        });

        // Append all rows at once
        $wifiContent.append(
            $('<div>').append(
                tableTemplate.clone().append($('<tbody>').html(rows.join('')))
            )
        );

        // Initialize Bootstrap tooltips
        $wifiContent.find('[data-toggle="tooltip"]').tooltip({
            placement: 'top',
            container: 'body'
        });

        // Add timestamp information as the last item
        if (timestamp) {
            const date = new Date(timestamp * 1000);
            const lastSeenRow = `<tr><th>${escapeHtml(t('wifi.last_seen'))}</th><td>${escapeHtml(moment(date).fromNow())}</td></tr>`;
            $wifiContent.find('tbody').append(lastSeenRow);
        }

        if (hostnameRows.length) {
            $machineHostname.append(hostnameRows.join(''));
        }

        // Process known networks (deferred until Wi-Fi tab is shown under Summary preload)
        scheduleKnownNetworks(data[0].known_networks);
    }
});
</script>
