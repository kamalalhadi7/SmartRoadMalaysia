<?php

if(isset($_FILES['image'])){

    $targetDir = "uploads/";

    $fileName =
        time() . "_" .
        basename($_FILES["image"]["name"]);

    $targetFile =
        $targetDir . $fileName;

    if(move_uploaded_file(
            $_FILES["image"]["tmp_name"],
            $targetFile)){

        echo json_encode([
            "success" => true,
            "image_url" => $targetFile
        ]);

    }else{

        echo json_encode([
            "success" => false
        ]);
    }
}
?>