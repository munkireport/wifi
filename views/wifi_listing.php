<?php $this->view('partials/head'); ?>

<div class="container">
  <div class="row">
      <div class="col-lg-12">
          <h3><span data-i18n="wifi.wifi"></span> <span id="total-count" class='label label-primary'>…</span>
              <?php if (conf('auth_secure') && $_SESSION['role'] == 'admin'): ?>
              <button class="btn btn-sm btn-primary" id="force-update" style="margin-left: 10px;">Update BSSID Aliases</button>
              <?php endif; ?>
          </h3>
          <table class="table table-striped table-condensed table-bordered">
            <thead>
              <tr>
                  <th data-i18n="listing.computername" data-colname='machine.computer_name'></th>
                  <th data-i18n="serial" data-colname='reportdata.serial_number'></th>
                  <th data-colname='wifi.ssid'>SSID</th>
                  <th data-i18n="wifi.bssid_alias" data-colname='wifi.bssid_alias'></th>
                  <th data-colname='wifi.bssid'>BSSID</th>
                  <th data-i18n="wifi.state" data-colname='wifi.state'></th>
                  <th data-i18n="wifi.private_mac_address" data-colname='wifi.private_mac_address'></th>
                  <th data-i18n="wifi.lasttxrate_short" data-colname='wifi.lasttxrate'></th>
                  <th data-i18n="wifi.channel" data-colname='wifi.channel'></th>
                  <th data-colname='wifi.snr'>SNR</th>
                  <th data-colname='wifi.agrctlrssi'>RSSI</th>
                  <th data-i18n="wifi.agrctlnoise_short" data-colname='wifi.agrctlnoise'></th>
                  <th data-i18n="wifi.phy_mode" data-colname='wifi.phy_mode'></th>
                  <th data-i18n="wifi.link_auth" data-colname='wifi.link_auth'></th>
                  <th data-i18n="wifi.op_mode" data-colname='wifi.op_mode'></th>
                  <th data-i18n='wifi.country_code' data-colname='wifi.country_code'></th>
                  <th data-colname='wifi.mcs'>MCS</th>
                  <th data-i18n='wifi.private_mac_mode_user' data-colname='wifi.private_mac_mode_user'></th>
                  <th data-i18n='wifi.last_seen' data-colname='reportdata.timestamp'></th>
              </tr>
            </thead>
            <tbody>
                <tr>
                    <td data-i18n="listing.loading" colspan="19" class="dataTables_empty"></td>
                </tr>
            </tbody>
          </table>
    </div> <!-- /span -->
  </div> <!-- /row -->
</div>  <!-- /container -->

<style>
.tooltip-inner {
    max-width: 300px !important;
    min-width: 200px !important;
    text-align: left !important;
    white-space: normal !important;
    word-wrap: break-word !important;
}
.tooltip.top {
    margin-top: -10px !important;
}
.tooltip.top .tooltip-arrow {
    bottom: -5px !important;
}
</style>

<script type="text/javascript">

    $(document).on('appUpdate', function(e){
        var oTable = $('.table').DataTable();
        oTable.ajax.reload();
        return;
    });

    $(document).on('appReady', function(e, lang) {
        // MCS value explanations mapping
        var mcsExplanations = {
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

        // Get column names from data attribute
        var columnDefs = [],
            col = 0; // Column counter
        $('.table th').map(function(){
              columnDefs.push({name: $(this).data('colname'), targets: col, render: $.fn.dataTable.render.text()});
              col++;
        });
        oTable = $('.table').dataTable( {
            columnDefs: columnDefs,
            ajax: {
                url: appUrl + '/datatables/data',
                type: "POST",
                data: function(d){
                     d.mrColNotEmpty = "state";
                     
                    // Look for SNR range pattern
                    if(d.search.value.match(/^snr>=\d+,<\d+$/)) {
                        // Extract the range values
                        var range = d.search.value.match(/^snr>=(\d+),<(\d+)$/);
                        if (range) {
                            // Add column specific search for SNR column (index 9)
                            d.columns[9].search.value = ' BETWEEN ' + range[1] + ' AND ' + (parseInt(range[2])-1) + ' AND wifi.snr > 0';
                            // Clear global search
                            d.search.value = '';
                        }
                    }
                    
                    // Look for SNR less than pattern
                    if(d.search.value.match(/^snr<\d+$/)) {
                        // Extract the value
                        var value = d.search.value.match(/^snr<(\d+)$/);
                        if (value) {
                            // Add column specific search for SNR column (index 9)
                            d.columns[9].search.value = '< ' + value[1] + ' AND wifi.snr > 0';
                            // Clear global search
                            d.search.value = '';
                        }
                    }
                    
                    // Look for SNR greater than or equal pattern
                    if(d.search.value.match(/^snr>=\d+$/)) {
                        // Extract the value
                        var value = d.search.value.match(/^snr>=(\d+)$/);
                        if (value) {
                            // Add column specific search for SNR column (index 9)
                            d.columns[9].search.value = '>= ' + value[1] + ' AND wifi.snr > 0';
                            // Clear global search
                            d.search.value = '';
                        }
                    }
                }
            },
            dom: mr.dt.buttonDom,
            buttons: mr.dt.buttons,
            createdRow: function( nRow, aData, iDataIndex ) {
                function escapeHtml(str) {
                    return String(str == null ? '' : str)
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;');
                }

                // Update name in first column to link (.text so DT-escaped entities stay text)
                var name=$('td:eq(0)', nRow).text();
                if(name == ''){name = "No Name"};
                var sn=$('td:eq(1)', nRow).text();
                var link = mr.getClientDetailLink(name, sn, '#tab_wifi-tab');
                $('td:eq(0)', nRow).html(link);

                // Format wifi state
                var wifistate=$('td:eq(5)', nRow).text();
                wifistate = wifistate == 'running' ? i18n.t('wifi.running') :
                wifistate = wifistate == 'off' ? i18n.t('wifi.off') :
                wifistate = wifistate == 'no wifi' ? i18n.t('wifi.no_wifi') :
                wifistate = wifistate == 'init' ? i18n.t('wifi.init') :
                wifistate = wifistate == 'sharing' ? i18n.t('wifi.sharing') :
                (wifistate === 'unknown' ? i18n.t('wifi.unknown') : wifistate)
                
                // Apply state formatting with colored label
                var stateClass = '';
                if (wifistate === i18n.t('wifi.running')) {
                    stateClass = 'success';
                } else if (wifistate === i18n.t('wifi.off') || wifistate === i18n.t('wifi.no_wifi')) {
                    stateClass = 'danger';
                } else {
                    stateClass = 'warning';
                }
                $('td:eq(5)', nRow).html('<span class="label label-' + stateClass + '">' + escapeHtml(wifistate) + '</span>');

                // Format Last Tx
                var maxTx=$('td:eq(6)', nRow).text();
                if (maxTx != ""){
                    $('td:eq(6)', nRow).html('<span title="'+escapeHtml(maxTx*0.125)+' MB/sec">'+escapeHtml(maxTx)+" Mbps</span>");
                }

                // Calculate signal to noise ratio
                var snr=$('td:eq(9)', nRow).text();
                var rssi=$('td:eq(10)', nRow).text();
                var noise=$('td:eq(11)', nRow).text();
                var snrValue = '';
                
                if (snr !== "") {
                    snrValue = parseInt(snr, 10);
                } else if (rssi !== "" && noise !== "") {
                    snrValue = parseInt(rssi, 10) - parseInt(noise, 10);
                }
                
                // Apply SNR formatting with colored label
                if (snrValue !== '' && !isNaN(snrValue)) {
                    var snrClass = '';
                    if (snrValue < 20) {
                        snrClass = 'danger';
                    } else if (snrValue < 25) {
                        snrClass = 'warning';
                    } else if (snrValue < 30) {
                        snrClass = 'info';
                    } else {
                        snrClass = 'success';
                    }
                    $('td:eq(9)', nRow).html('<span class="label label-' + snrClass + '" title="' + escapeHtml(i18n.t('wifi.snr_detail')) + '">' + escapeHtml(snrValue) + ' db</span>');
                }

                // Format RSSI
                rssi=$('td:eq(10)', nRow).text();
                if (rssi !== "") {
                    $('td:eq(10)', nRow).html('<span title="'+escapeHtml(i18n.t('wifi.rssi_detail'))+'">'+escapeHtml(rssi)+' db</span>');
                }

                // Format Noise
                noise=$('td:eq(11)', nRow).text();
                if (noise !== "") {
                    $('td:eq(11)', nRow).html('<span title="'+escapeHtml(i18n.t('wifi.noise_detail'))+'">'+escapeHtml(noise)+' db</span>');
                }

                // Format Link Auth
                var linkauth=$('td:eq(13)', nRow).text();
                linkauth = linkauth == 'none' ? i18n.t('wifi.none') :
                linkauth = linkauth == '802.1x' ? i18n.t('wifi.802.1x') :
                linkauth = linkauth == 'leap' ? i18n.t('wifi.leap') :
                linkauth = linkauth == 'wps' ? i18n.t('wifi.wps') :
                linkauth = linkauth == 'wep' ? i18n.t('wifi.wep') :
                linkauth = linkauth == 'wpa' ? i18n.t('wifi.wpa') :
                linkauth = linkauth == 'wpa-psk' ? i18n.t('wifi.wpa-psk') :
                linkauth = linkauth == 'wpa2-psk' ? i18n.t('wifi.wpa2-psk') :
                linkauth = linkauth == 'wpa3-sae' ? i18n.t('wifi.wpa3-sae') :
                (linkauth === 'wpa2' ? i18n.t('wifi.wpa2') : linkauth)
                $('td:eq(13)', nRow).text(linkauth)

                // Format AP Mode
                var apmode=$('td:eq(14)', nRow).text();
                apmode = apmode == 'station' ? i18n.t('wifi.station') :
                apmode = apmode == 'station ' ? i18n.t('wifi.station') : (apmode)
                $('td:eq(14)', nRow).text(apmode)

                // Format MCS with Bootstrap tooltip
                var mcs=$('td:eq(16)', nRow).text();
                if (mcs !== "" && mcsExplanations[mcs]) {
                    $('td:eq(16)', nRow).html('<span data-toggle="tooltip" data-placement="top" title="' + escapeHtml(mcsExplanations[mcs]) + '">' + escapeHtml(mcs) + '</span>');
                    // Initialize tooltip for this specific element with custom options
                    $('td:eq(16) span[data-toggle="tooltip"]', nRow).tooltip({
                        placement: 'top',
                        container: 'body',
                        html: false
                    });
                }

                // Blank row if no wifi
                wifistate=$('td:eq(5)', nRow).text();
                if ( wifistate.includes(i18n.t('wifi.no_wifi')) || wifistate.includes(i18n.t('wifi.off')) || wifistate.includes(i18n.t('wifi.init'))) {
                    $('td:eq(2)', nRow).text("")
                    $('td:eq(3)', nRow).text("")
                    $('td:eq(4)', nRow).text("")
                    $('td:eq(6)', nRow).text("")
                    $('td:eq(7)', nRow).text("")
                    $('td:eq(8)', nRow).text("")
                    $('td:eq(9)', nRow).text("")
                    $('td:eq(10)', nRow).text("")
                    $('td:eq(11)', nRow).text("")
                    $('td:eq(12)', nRow).text("")
                    $('td:eq(13)', nRow).text("")
                    $('td:eq(14)', nRow).text("")
                    $('td:eq(15)', nRow).text("")
                    $('td:eq(16)', nRow).text("")
                    $('td:eq(17)', nRow).text("")
                    $('td:eq(18)', nRow).text("")
                }
                
                // Format timestamp in last seen column
                var timestamp = $('td:eq(18)', nRow).text();
                if (timestamp) {
                    var date = new Date(timestamp * 1000);
                    $('td:eq(18)', nRow).text(moment(date).fromNow());
                }
            }
        });

        // Add click handler for the Update BSSID Aliases button (admin POST + CSRF)
        $('#force-update').on('click', function() {
            $.ajax({
                url: appUrl + '/module/wifi/force_update',
                type: 'POST',
                dataType: 'json',
                success: function(data) {
                    if (data.status === 'error') {
                        alert(data.message || 'Error updating aliases');
                        return;
                    }
                    alert('Updated ' + data.updated + ' of ' + data.total + ' records with BSSID aliases');
                    // Reload the page to see updates
                    location.reload();
                },
                error: function() {
                    alert('Error updating aliases');
                }
            });
        });
    });
</script>

<?php $this->view('partials/foot'); ?>
