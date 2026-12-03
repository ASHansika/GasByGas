<?php
// Live outlet search: called by the jQuery keyup handler on the customer page

require_once dirname(__DIR__) . '/db_connection.php';

if (isset($_POST['input']) && trim($_POST['input']) !== "") {
    $search = "%" . trim($_POST['input']) . "%";

    $sql = "SELECT outlet_id, outlet_name, phone_number, email, district, outlet_address
            FROM outlet_details
            WHERE district LIKE ? OR outlet_name LIKE ? OR outlet_address LIKE ?
            ORDER BY district, outlet_name";
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("sss", $search, $search, $search);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            echo "<table>";
            echo "<tr>
                    <th>Outlet ID</th>
                    <th>Outlet Name</th>
                    <th>District</th>
                    <th>Address</th>
                    <th>Phone</th>
                    <th>Email</th>
                  </tr>";
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['outlet_id']) . "</td>";
                echo "<td>" . htmlspecialchars($row['outlet_name']) . "</td>";
                echo "<td>" . htmlspecialchars($row['district']) . "</td>";
                echo "<td>" . htmlspecialchars($row['outlet_address']) . "</td>";
                echo "<td>" . htmlspecialchars($row['phone_number']) . "</td>";
                echo "<td>" . htmlspecialchars($row['email']) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p>No outlets found for that location.</p>";
        }
        $stmt->close();
    } else {
        echo "<p>Search failed: " . htmlspecialchars($conn->error) . "</p>";
    }
}

$conn->close();