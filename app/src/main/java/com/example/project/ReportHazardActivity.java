package com.example.project;

import android.Manifest;
import android.content.Intent;
import android.content.SharedPreferences;
import android.content.pm.PackageManager;
import android.graphics.Bitmap;
import android.graphics.BitmapFactory;
import android.net.Uri;
import android.os.Bundle;
import android.util.Base64;
import android.widget.ArrayAdapter;
import android.widget.Button;
import android.widget.EditText;
import android.widget.ImageView;
import android.widget.Spinner;
import android.widget.TextView;
import android.widget.Toast;

import androidx.activity.result.ActivityResultLauncher;
import androidx.activity.result.contract.ActivityResultContracts;
import androidx.annotation.NonNull;
import androidx.appcompat.app.AppCompatActivity;
import androidx.core.app.ActivityCompat;

import com.android.volley.Request;
import com.android.volley.RequestQueue;
import com.android.volley.toolbox.StringRequest;
import com.android.volley.toolbox.Volley;
import com.google.android.gms.location.FusedLocationProviderClient;
import com.google.android.gms.location.LocationServices;
import com.google.android.gms.location.Priority;
import com.google.android.gms.tasks.CancellationTokenSource;
import java.io.ByteArrayOutputStream;
import java.io.InputStream;
import java.text.SimpleDateFormat;
import java.util.Calendar;
import java.util.HashMap;
import java.util.Locale;
import java.util.Map;

public class ReportHazardActivity extends AppCompatActivity {

    Spinner spType;
    EditText etDescription;
    Button btnLocation, btnSubmit, btnSelectImage;
    TextView txtLocation, txtDate, txtTime;
    ImageView imgPreview;

    double latitude = 0;
    double longitude = 0;

    Uri imageUri;
    Bitmap bitmap;

    FusedLocationProviderClient fusedLocationClient;

    private static final int LOCATION_REQUEST = 100;
    // Base URL is now managed in Config.java

    private final ActivityResultLauncher<String> imagePicker =
            registerForActivityResult(
                    new ActivityResultContracts.GetContent(),
                    uri -> {
                        if (uri != null) {
                            imageUri = uri;
                            imgPreview.setImageURI(uri);
                            try {
                                InputStream inputStream = getContentResolver().openInputStream(uri);
                                // Use a more memory-efficient way to decode large images
                                BitmapFactory.Options options = new BitmapFactory.Options();
                                options.inJustDecodeBounds = true;
                                BitmapFactory.decodeStream(getContentResolver().openInputStream(uri), null, options);
                                
                                // Target max size 1024px
                                int scale = 1;
                                while (options.outWidth / scale / 2 >= 1024 && options.outHeight / scale / 2 >= 1024) {
                                    scale *= 2;
                                }
                                
                                options.inJustDecodeBounds = false;
                                options.inSampleSize = scale;
                                bitmap = BitmapFactory.decodeStream(getContentResolver().openInputStream(uri), null, options);
                            } catch (Exception e) {
                                e.printStackTrace();
                                Toast.makeText(this, "Failed to load image", Toast.LENGTH_SHORT).show();
                            }
                        }
                    });

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_report_hazard);

        spType = findViewById(R.id.spType);
        etDescription = findViewById(R.id.etDescription);
        btnLocation = findViewById(R.id.btnLocation);
        btnSubmit = findViewById(R.id.btnSubmit);
        findViewById(R.id.btnBack).setOnClickListener(v -> finish());
        txtLocation = findViewById(R.id.txtLocation);
        txtDate = findViewById(R.id.txtDate);
        txtTime = findViewById(R.id.txtTime);

        imgPreview = findViewById(R.id.imgPreview);
        btnSelectImage = findViewById(R.id.btnSelectImage);

        // Set current date and time
        setCurrentDateTime();

        fusedLocationClient = LocationServices.getFusedLocationProviderClient(this);

        String[] hazards = {
                "Pothole",
                "Flood",
                "Fallen Tree",
                "Traffic Light"
        };

        ArrayAdapter<String> adapter = new ArrayAdapter<>(
                this,
                android.R.layout.simple_spinner_item,
                hazards
        );

        adapter.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item);
        spType.setAdapter(adapter);

        btnLocation.setOnClickListener(v -> getLocation());
        btnSelectImage.setOnClickListener(v -> imagePicker.launch("image/*"));
        btnSubmit.setOnClickListener(v -> submitHazard());
    }

    private void setCurrentDateTime() {
        Calendar calendar = Calendar.getInstance();
        
        SimpleDateFormat dateFormat = new SimpleDateFormat("yyyy-MM-dd", Locale.getDefault());
        String date = dateFormat.format(calendar.getTime());
        
        SimpleDateFormat timeFormat = new SimpleDateFormat("hh:mm a", Locale.getDefault());
        String time = timeFormat.format(calendar.getTime());
        
        txtDate.setText(date);
        txtTime.setText(time);
    }

    private void getLocation() {
        if (ActivityCompat.checkSelfPermission(this, Manifest.permission.ACCESS_FINE_LOCATION) != PackageManager.PERMISSION_GRANTED) {
            ActivityCompat.requestPermissions(this, new String[]{Manifest.permission.ACCESS_FINE_LOCATION}, LOCATION_REQUEST);
            return;
        }

        Toast.makeText(this, "Fetching location...", Toast.LENGTH_SHORT).show();

        // Try getting last known location first
        fusedLocationClient.getLastLocation().addOnSuccessListener(location -> {
            if (location != null) {
                updateLocationUI(location.getLatitude(), location.getLongitude());
            } else {
                // If last location is null, request a fresh one
                requestCurrentLocation();
            }
        }).addOnFailureListener(e -> requestCurrentLocation());
    }

    private void requestCurrentLocation() {
        if (ActivityCompat.checkSelfPermission(this, Manifest.permission.ACCESS_FINE_LOCATION) != PackageManager.PERMISSION_GRANTED) return;

        CancellationTokenSource cts = new CancellationTokenSource();
        fusedLocationClient.getCurrentLocation(Priority.PRIORITY_HIGH_ACCURACY, cts.getToken())
                .addOnSuccessListener(location -> {
                    if (location != null) {
                        updateLocationUI(location.getLatitude(), location.getLongitude());
                    } else {
                        Toast.makeText(this, "Could not get location. Make sure GPS is ON.", Toast.LENGTH_LONG).show();
                    }
                });
    }

    private void updateLocationUI(double lat, double lng) {
        latitude = lat;
        longitude = lng;
        txtLocation.setText(String.format(Locale.getDefault(), "Latitude: %.6f\nLongitude: %.6f", latitude, longitude));
    }

    private void submitHazard() {
        if (bitmap == null) {
            Toast.makeText(this, "Please select a photo", Toast.LENGTH_SHORT).show();
            return;
        }

        if (latitude == 0 && longitude == 0) {
            Toast.makeText(this, "Please click 'Get Location' to provide the hazard location", Toast.LENGTH_SHORT).show();
            return;
        }

        SharedPreferences sp = getSharedPreferences("UserSession", MODE_PRIVATE);
        String username = sp.getString("username", "Guest");

        String url = Config.BASE_URL + "report_hazard.php";

        StringRequest stringRequest = new StringRequest(Request.Method.POST, url,
                response -> {
                    if (response.trim().equals("success")) {
                        Toast.makeText(ReportHazardActivity.this, "Hazard Reported Successfully", Toast.LENGTH_SHORT).show();
                        finish();
                    } else {
                        Toast.makeText(ReportHazardActivity.this, "Error: " + response, Toast.LENGTH_SHORT).show();
                    }
                },
                error -> {
                    String message = error.toString();
                    if (error instanceof com.android.volley.NoConnectionError) {
                        message = "Server not reachable. Check your IP and XAMPP.";
                    } else if (error instanceof com.android.volley.TimeoutError) {
                        message = "Upload timed out. Image might be too large.";
                    }
                    Toast.makeText(ReportHazardActivity.this, "Connection Error: " + message, Toast.LENGTH_LONG).show();
                }) {
            @Override
            protected Map<String, String> getParams() {
                Map<String, String> params = new HashMap<>();
                params.put("username", username);
                params.put("type", spType.getSelectedItem().toString());
                params.put("description", etDescription.getText().toString());
                params.put("latitude", String.valueOf(latitude));
                params.put("longitude", String.valueOf(longitude));
                params.put("date", txtDate.getText().toString());
                params.put("time", txtTime.getText().toString());
                params.put("image", imageToString(bitmap));
                return params;
            }
        };

        VolleySingleton.getInstance(this).addToRequestQueue(stringRequest);
    }

    private String imageToString(Bitmap bitmap) {
        if (bitmap == null) return "";
        
        // Final resize check before encoding
        int maxWidth = 1024;
        int maxHeight = 1024;
        float ratio = Math.min((float) maxWidth / bitmap.getWidth(), (float) maxHeight / bitmap.getHeight());
        
        Bitmap finalBitmap = bitmap;
        if (ratio < 1.0f) {
            int width = Math.round(ratio * bitmap.getWidth());
            int height = Math.round(ratio * bitmap.getHeight());
            finalBitmap = Bitmap.createScaledBitmap(bitmap, width, height, true);
        }

        ByteArrayOutputStream outputStream = new ByteArrayOutputStream();
        // Use 70% quality as a good balance
        finalBitmap.compress(Bitmap.CompressFormat.JPEG, 70, outputStream);
        byte[] imageBytes = outputStream.toByteArray();
        return Base64.encodeToString(imageBytes, Base64.NO_WRAP);
    }

    @Override
    public void onRequestPermissionsResult(int requestCode, @NonNull String[] permissions, @NonNull int[] grantResults) {
        super.onRequestPermissionsResult(requestCode, permissions, grantResults);
        if (requestCode == LOCATION_REQUEST) {
            if (grantResults.length > 0 && grantResults[0] == PackageManager.PERMISSION_GRANTED) {
                getLocation();
            }
        }
    }
}
