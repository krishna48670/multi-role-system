<?php
/**
 * ExcelReader Class
 * Purpose: CSV file ko read karna aur data array me return karna
 */
class ExcelReader {
    
    /**
     * CSV file read karne ka function
     * 
     * @param string $filePath - CSV file ka full path
     * @return array - Data array (rows aur columns)
     */
    public static function readCSV($filePath) {
        // Empty array banao data store karne ke liye
        $data = [];
        
        // File ko open karo reading mode me
        // fopen() - file open karta hai
        // "r" means read mode
        if (($handle = fopen($filePath, "r")) !== FALSE) {
            
            // STEP 1: Pehli line (header) skip karo
            // fgetcsv() - ek line read karta hai aur comma se split karta hai
            $header = fgetcsv($handle);
            
            // STEP 2: Baaki saari lines read karo
            // while loop - jab tak file khatam nahi hoti, read karte raho
            while (($row = fgetcsv($handle)) !== FALSE) {
                
                // Empty rows skip karo
                // $row[0] pehla column hai (Sr No)
                if (!empty($row[0])) {
                    // Data array me add karo
                    $data[] = $row;
                }
            }
            
            // File close karo (important!)
            fclose($handle);
        }
        
        // Saara data return karo
        return $data;
    }
    
    /**
     * File type detect karke read karna
     */
    public static function readFile($filePath) {
        // File extension nikalo
        // pathinfo() - file info deta hai
        // PATHINFO_EXTENSION - sirf extension deta hai (e.g., "csv")
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        
        // Check karo extension kya hai
        if ($extension == 'csv') {
            // CSV hai to CSV reader use karo
            return self::readCSV($filePath);
        } else {
            // Agar CSV nahi hai to error throw karo
            throw new Exception("Only CSV files are supported. Please upload a .csv file");
        }
    }
}
?>
```

### **Kya karta hai ye code?**

1. **`readCSV()`**: CSV file open karta hai, line by line read karta hai
2. **`fgetcsv()`**: Ek line ko read karta hai aur comma se split karke array banata hai
3. **`readFile()`**: File extension check karta hai aur CSV reader call karta hai

### **Example:**

Agar CSV file me ye data hai:
```
Sr,Company,Contact
1,ABC,John
2,XYZ,Jane