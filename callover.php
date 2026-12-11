
<html>
<head>
<link href="https://cdn.jsdelivr.net/npm/bootsrap@5.0.0-beta1/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- CSS only -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0-beta1/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-0evHe/X+R7YkIZDRvuzKMRqM+OrBnVFBL6DOitfPri4tjfHxaWutUpFmBp4vmVor" crossorigin="anonymous">
<title>Transaction | Report</title>
 <meta charset="utf-8">
 <meta name="viewport" content="width=device-width, initial-scale=1">
<style>
    
    @media print {
    .hidden-print,
    .hidden-print * {
    display: none !important;
    }
}

@media print{
.button{
display: none;
	}
}
@media print
{
@page{
margin-top:0;
margin-bottom:0;
margin-left:5px;
margin-right:5px;
}
</style>
</head>
<body>
<div class="container">
		<div class="row">
			<div class="col-md-12">
 				<div class="card mt-5">
 					<div class="card-header">
 						<h4></h4>
						</div>
						<div class="card-body">
 							<form action="" method ="GET">
 							 <div class="row">
 							 	<div class="col-md-4">
 							 	  <div class="form-group">
 							 	   <label>From</label>
 							 	   <input type="date" name="from_date" class="form-control">
 							      </div>
 							 	</div>
 							 	<div class="col-md-4">
 							 	  <div class="form-group">
 							 	   <label>To</label>
 							 	   <input type="date" name="to_date" class="form-control">
 							      </div>
 							 	</div>
 							 	<div class="col-md-4">
 							 	  <div class="form-group">
 							 	   <!--<label>Click to filter</label><br>-->
 							 	   <br>
 							 	   <button  type ="submit"class="hidden-print btn btn-success">Filter Report</button>
 							      </div>
 							 	</div>
 							 </div>
 							</form>
						</div>
					</div>
				 </div>
				  <div class="card-body">
				      <table class="table table-bodered">
				          <thead>
                              <tr style="color: #ffffff;background-color: #009879;">
				                  <th>Client's ID</th>
                                    <th>Client's Name</th>
                                    <th>Qty</th>
                                    <!--<th>Serial Number(s)</th>
                                    <th>In-Active</th>
                                     <th>In-Active</th>-->
                                    <th>Date</th>
				              </tr>
				          </thead>
				      <tbody>
				          <?php
                      include 'connectClient.php';
                      $conn = OpenCon();
                      if(isset($_GET['from_date']) && isset($_GET['to_date']))
                      {
                         $total =0; 
                         $active =0;
                         $inactive =0;

                        $from_date = ($_GET['from_date']);
                        $to_date =($_GET['to_date']);
                          

                        $query ="select * from Cliet_details where startdate between '$from_date' AND '$to_date' ORDER BY startdate";

                        $query_run = mysqli_query($conn, $query);

                        if(mysqli_num_rows($query_run)> 0)
                        		{
                                 foreach($query_run as $row)
                                 {
                                    $total= $row['qty']+$total; 
                                    $active= $row['active']+$active;  
                                    $inactive= $row['inactive']+$inactive;  
                                  ?>
                                  
                                  <tr>
                                      <td><?=$row['clientid'];?></td>
                                      <td><?=$row['cname'];?></td>
                                      <td><?=$row['qty'];?></td>
                                      <!--<td><?=$row['inactive'];?></td>
                                      <td><?=$row['active'];?></td>
                                     <td><?=$row['serialnum'];?></td>-->
                                     <td><?=$row['startdate'];?></td>
                                  </tr>
                                  <?php
                             	}
                             	
                        		}else{
                        		echo "No records found";
                        	}

                      }
                      // echo '<tr><td></td>';
                        echo '<td></td>';
                        echo '<td><strong><u>Transaction Summary:</u></strong></td>';
                        echo '<td><strong><i>Total Terminals:</i></strong></td>';
                        echo '<td><strong>'.$total.'</strong></td></tr>';
                        //echo '<td><strong>'.number_format($vat,2).'</strong></td></tr>';
                        echo '<tr><td></td>';
                        echo '<td></td>';
                        
                        // echo '<td><strong></strong></td>';
                        echo '<td><strong><i>Active Terminals:</i></strong></td>';
                        echo '<td><strong>'.$active.'</strong></td></tr>';
                        
                        // echo '<tr><td></td>';
                        echo '<td></td>';
                        echo '<td><strong></strong></td>';
                        echo '<td><strong><i>Inactive Terminals:</i></strong></td>';
                        echo '<td><strong>'.$inactive.'</strong></td></tr>';
                        
				  	?>
				  	</tbody>
				  	</table>
				  	<div style="float:right">
				  	<a href="add_client.php"> <button class="hidden-print btn btn-success">Add New Client</button></a>
				  	<!--<a href="#"> <button class="hidden-print btn btn-success">Generate PDF</button></a>-->
				  	<a href="#"> <button class="hidden-print btn btn-success" id="btnPrint">Print Report</button></a>
				  	<!--<button id="btnPrint" class="hidden-print" style="cursor:pinter">Print</button>-->
				  	</div>
				  
				  </div>
			</div>
		</div>
</div>
<script type="text/javascript">
            const $btnPrint = document.querySelector("#btnPrint");
$btnPrint.addEventListener("click", () => {
    window.print();
});
        </script>
</body>
</html>