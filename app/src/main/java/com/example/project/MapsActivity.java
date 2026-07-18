package com.example.project;

import android.Manifest;
import android.content.pm.PackageManager;
import android.os.Bundle;
import android.widget.Toast;

import androidx.annotation.NonNull;
import androidx.core.app.ActivityCompat;
import androidx.fragment.app.FragmentActivity;

import com.android.volley.Request;
import com.android.volley.RequestQueue;
import com.android.volley.toolbox.StringRequest;
import com.android.volley.toolbox.Volley;
import com.google.android.gms.location.FusedLocationProviderClient;
import com.google.android.gms.location.LocationServices;
import com.google.android.gms.maps.CameraUpdateFactory;
import com.google.android.gms.maps.GoogleMap;
import com.google.android.gms.maps.OnMapReadyCallback;
import com.google.android.gms.maps.SupportMapFragment;
import com.google.android.gms.maps.model.BitmapDescriptorFactory;
import com.google.android.gms.maps.model.LatLng;
import com.google.android.gms.maps.model.MarkerOptions;
import com.google.android.gms.location.Priority;
import com.google.android.gms.tasks.CancellationTokenSource;
import com.google.android.material.button.MaterialButton;
import com.google.android.material.dialog.MaterialAlertDialogBuilder;

import org.json.JSONArray;
import org.json.JSONException;
import org.json.JSONObject;

public class MapsActivity extends FragmentActivity implements OnMapReadyCallback {

    private GoogleMap mMap;
    private FusedLocationProviderClient fusedLocationClient;
    private MaterialButton btnFilter, btnRefresh;

    private static final int LOCATION_REQUEST = 100;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_maps);

        fusedLocationClient = LocationServices.getFusedLocationProviderClient(this);
        btnFilter = findViewById(R.id.btnFilter);
        btnRefresh = findViewById(R.id.btnRefresh);

        btnRefresh.setOnClickListener(v -> {
            if (mMap != null) {
                mMap.clear();
                showCurrentLocation();
                loadHazards();
                Toast.makeText(this, "Refreshing hazards...", Toast.LENGTH_SHORT).show();
            }
        });

        btnFilter.setOnClickListener(v -> {
            showFilterMenu();
        });

        SupportMapFragment mapFragment = (SupportMapFragment) getSupportFragmentManager().findFragmentById(R.id.map);
        if (mapFragment != null) {
            mapFragment.getMapAsync(this);
        }
    }

    private void showFilterMenu() {
        String[] types = {"All", "Pothole", "Flood", "Fallen Tree", "Traffic Light", "Other"};
        
        new MaterialAlertDialogBuilder(this)
                .setTitle("Filter Hazards")
                .setItems(types, (dialog, which) -> {
                    String selectedType = types[which];
                    if (selectedType.equals("All")) {
                        loadHazards();
                    } else {
                        filterHazards(selectedType);
                    }
                })
                .show();
    }

    private void filterHazards(String filterType) {
        if (mMap == null) return;
        mMap.clear();
        showCurrentLocation();
        
        String url = Config.BASE_URL + "get_hazard.php";
        StringRequest stringRequest = new StringRequest(Request.Method.GET, url,
                response -> {
                    try {
                        JSONArray jsonArray = new JSONArray(response);
                        for (int i = 0; i < jsonArray.length(); i++) {
                            JSONObject hazard = jsonArray.getJSONObject(i);
                            String status = hazard.optString("status", "Active").trim();
                            String type = hazard.optString("type", "");
                            
                            // Check for various resolved indicators (Case-insensitive "Resolved", "Fixed", or "1")
                            boolean isResolved = status.equalsIgnoreCase("Resolved") || 
                                               status.equalsIgnoreCase("Fixed") || 
                                               status.equals("1");

                            if (type.equalsIgnoreCase(filterType) && !isResolved) {
                                double lat = hazard.getDouble("latitude");
                                double lng = hazard.getDouble("longitude");
                                String description = hazard.getString("description");
                                String reporter = hazard.optString("username", "Unknown");

                                LatLng position = new LatLng(lat, lng);
                                mMap.addMarker(new MarkerOptions()
                                        .position(position)
                                        .title(type)
                                        .snippet(description + " (By: " + reporter + ")")
                                        .icon(BitmapDescriptorFactory.defaultMarker(170.0f))); // Teal-ish hue
                            }
                        }
                    } catch (JSONException e) {
                        e.printStackTrace();
                    }
                },
                error -> Toast.makeText(this, "Filter error", Toast.LENGTH_SHORT).show());

        stringRequest.setShouldCache(false);
        VolleySingleton.getInstance(this).addToRequestQueue(stringRequest);
    }

    @Override
    public void onMapReady(@NonNull GoogleMap googleMap) {
        mMap = googleMap;

        // Load hazards immediately when the map is ready
        loadHazards();

        if (ActivityCompat.checkSelfPermission(this, Manifest.permission.ACCESS_FINE_LOCATION) != PackageManager.PERMISSION_GRANTED) {
            ActivityCompat.requestPermissions(this, new String[]{Manifest.permission.ACCESS_FINE_LOCATION}, LOCATION_REQUEST);
            return;
        }

        showCurrentLocation();
    }

    private void showCurrentLocation() {
        if (ActivityCompat.checkSelfPermission(this, Manifest.permission.ACCESS_FINE_LOCATION) != PackageManager.PERMISSION_GRANTED) {
            return;
        }

        mMap.setMyLocationEnabled(true);

        // Try last known location
        fusedLocationClient.getLastLocation().addOnSuccessListener(location -> {
            if (location != null) {
                updateMapLocation(location.getLatitude(), location.getLongitude());
            } else {
                // Request fresh location fix
                requestFreshLocation();
            }
        });
    }

    private void requestFreshLocation() {
        if (ActivityCompat.checkSelfPermission(this, Manifest.permission.ACCESS_FINE_LOCATION) != PackageManager.PERMISSION_GRANTED) return;

        CancellationTokenSource cts = new CancellationTokenSource();
        fusedLocationClient.getCurrentLocation(Priority.PRIORITY_HIGH_ACCURACY, cts.getToken())
                .addOnSuccessListener(location -> {
                    if (location != null) {
                        updateMapLocation(location.getLatitude(), location.getLongitude());
                    } else {
                        Toast.makeText(this, "Location unavailable. Enable GPS.", Toast.LENGTH_SHORT).show();
                    }
                });
    }

    private void updateMapLocation(double lat, double lng) {
        LatLng current = new LatLng(lat, lng);
        mMap.addMarker(new MarkerOptions().position(current).title("You Are Here"));
        mMap.animateCamera(CameraUpdateFactory.newLatLngZoom(current, 15));
    }

    private void loadHazards() {
        if (mMap == null) return;
        mMap.clear();
        showCurrentLocation();

        String url = Config.BASE_URL + "get_hazard.php";

        StringRequest stringRequest = new StringRequest(Request.Method.GET, url,
                response -> {
                    try {
                        JSONArray jsonArray = new JSONArray(response);
                        for (int i = 0; i < jsonArray.length(); i++) {
                            JSONObject hazard = jsonArray.getJSONObject(i);
                            
                            // Only show hazards that are NOT resolved
                            String status = hazard.optString("status", "Active").trim();
                            boolean isResolved = status.equalsIgnoreCase("Resolved") || 
                                               status.equalsIgnoreCase("Fixed") || 
                                               status.equals("1");
                            
                            if (isResolved) {
                                continue;
                            }

                            double lat = hazard.getDouble("latitude");
                            double lng = hazard.getDouble("longitude");
                            String type = hazard.getString("type");
                            String description = hazard.getString("description");
                            String reporter = hazard.optString("username", "Unknown");

                            LatLng position = new LatLng(lat, lng);
                            mMap.addMarker(new MarkerOptions()
                                    .position(position)
                                    .title(type)
                                    .snippet(description + " (By: " + reporter + ")")
                                    .icon(BitmapDescriptorFactory.defaultMarker(170.0f))); // Teal-ish hue
                        }
                    } catch (JSONException e) {
                        e.printStackTrace();
                        Toast.makeText(MapsActivity.this, "Error parsing hazards", Toast.LENGTH_SHORT).show();
                    }
                },
                error -> Toast.makeText(MapsActivity.this, "Error loading hazards: " + error.getMessage(), Toast.LENGTH_SHORT).show());

        stringRequest.setShouldCache(false);
        VolleySingleton.getInstance(this).addToRequestQueue(stringRequest);
    }

    @Override
    public void onRequestPermissionsResult(int requestCode, @NonNull String[] permissions, @NonNull int[] grantResults) {
        super.onRequestPermissionsResult(requestCode, permissions, grantResults);
        if (requestCode == LOCATION_REQUEST) {
            if (grantResults.length > 0 && grantResults[0] == PackageManager.PERMISSION_GRANTED) {
                showCurrentLocation();
            }
        }
    }
}
