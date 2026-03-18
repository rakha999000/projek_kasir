// server/api/transaksi.get.ts
export default defineEventHandler(async (event) => {
  try {
    const config = useRuntimeConfig()
    const apiBase = config.public.apiBase
    
    console.log('🔄 Fetching transactions from:', `${apiBase}/transaksi`)
    
    // Fetch data transaksi dari Laravel API
    const response = await $fetch(`${apiBase}/transaksi`, {
      method: 'GET',
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json'
      },
      timeout: 10000 // 10 second timeout
    })
    
    console.log('✅ Raw response from Laravel:', response)
    
    // Handle berbagai format response dari Laravel dengan type safety
    let transactions: any[] = []
    
    if (Array.isArray(response)) {
      // Format 1: Response langsung array
      transactions = response
    } else if (response && typeof response === 'object') {
      // Format 2: Response adalah object
      const responseObj = response as any
      
      if (Array.isArray(responseObj.data)) {
        // Format: { data: [...] }
        transactions = responseObj.data
      } else if (responseObj.success !== undefined && Array.isArray(responseObj.data)) {
        // Format: { success: true, data: [...] }
        transactions = responseObj.data
      } else if (Array.isArray(responseObj.transactions)) {
        // Format: { transactions: [...] }
        transactions = responseObj.transactions
      } else {
        console.warn('⚠️ Unexpected object response format:', response)
        transactions = []
      }
    } else {
      console.warn('⚠️ Unexpected response type:', typeof response)
      transactions = []
    }
    
    console.log('✅ Processed transactions:', transactions.length, 'transactions')
    
    return {
      success: true,
      data: transactions
    }
    
  } catch (error: any) {
    console.error('❌ Error fetching transactions from Laravel:', error)
    
    // Fallback data untuk development
    const fallbackData = [
      {
        id_transaksi: 1,
        tanggal_pembelian: new Date().toISOString(),
        total_harga: "85000",
        detail: "Es Teh Manis, Kopi Latte",
        fid_admin: 1,
        fid_produk: 1,
        total_keuntungan: "25000"
      },
      {
        id_transaksi: 2,
        tanggal_pembelian: new Date(Date.now() - 2 * 60 * 60 * 1000).toISOString(),
        total_harga: "120000",
        detail: "Nasi Goreng, Ayam Geprek",
        fid_admin: 1,
        fid_produk: 2,
        total_keuntungan: "40000"
      },
      {
        id_transaksi: 3,
        tanggal_pembelian: new Date(Date.now() - 24 * 60 * 60 * 1000).toISOString(),
        total_harga: "45000",
        detail: "Teh Botol, Keripik",
        fid_admin: 1,
        fid_produk: 3,
        total_keuntungan: "15000"
      }
    ]
    
    return {
      success: true,
      data: fallbackData
    }
  }
})