import { ref, computed, onMounted } from 'vue'
import client from '@/shared/api/client'
import { useToast } from '@/core/composables/useToast'

export function useAdminBackups() {
  const toast = useToast()

  // ── State ──
  const backups = ref([])
  const loading = ref(true)
  const totalCount = ref(0)
  const searchQuery = ref('')
  const extensionFilter = ref('')

  // Action Loading States
  const creating = ref(false)
  const restoring = ref(false)
  const uploading = ref(false)
  const deleting = ref({})
  const loadingSchedule = ref(false)
  const savingSchedule = ref(false)
  const emailingBackup = ref(false)
  const emailingFilename = ref(null)

  const emailSchedule = ref({
    enabled: true,
    recipient: '',
    default_super_admin_email: '',
    weekly_enabled: true,
    weekly_day: 0,
    monthly_enabled: true,
    monthly_day: 1,
    time: '02:00',
    max_attachment_mb: 12,
    retention_count: 14,
    timezone: 'Africa/Lagos',
    next_weekly_run: null,
    next_monthly_run: null,
    last_delivery: {},
  })

  // Modal States
  const showCreateModal = ref(false)
  const showRestoreModal = ref(false)
  const showUploadModal = ref(false)
  const selectedBackup = ref(null)
  const uploadFile = ref(null)

  // ── Fetch Backups ──
  const fetchBackups = async (silent = false) => {
    loading.value = true
    try {
      const res = await client.get('/admin/system/backups')
      const data = res.data?.data || res.data || {}
      backups.value = data.backups || []
      totalCount.value = data.total_count ?? backups.value.length
      if (!silent) toast.success('Snapshot registry synchronized')
    } catch (err) {
      toast.error('Failed to query database snapshots')
      console.error('Backups fetch error:', err)
    } finally {
      loading.value = false
    }
  }

  const fetchEmailSchedule = async () => {
    loadingSchedule.value = true
    try {
      const res = await client.get('/admin/system/backups/email-schedule')
      const data = res.data?.data || res.data || null
      if (data && typeof data === 'object') {
        emailSchedule.value = { ...emailSchedule.value, ...data }
      }
    } catch (err) {
      console.error('Failed to load backup email schedule:', err)
    } finally {
      loadingSchedule.value = false
    }
  }

  const saveEmailSchedule = async () => {
    savingSchedule.value = true
    try {
      const payload = {
        enabled: Boolean(emailSchedule.value.enabled),
        recipient: emailSchedule.value.recipient || null,
        weekly_enabled: Boolean(emailSchedule.value.weekly_enabled),
        weekly_day: Number(emailSchedule.value.weekly_day ?? 0),
        monthly_enabled: Boolean(emailSchedule.value.monthly_enabled),
        monthly_day: Number(emailSchedule.value.monthly_day ?? 1),
        time: emailSchedule.value.time || '02:00',
        max_attachment_mb: Number(emailSchedule.value.max_attachment_mb ?? 12),
        retention_count: Number(emailSchedule.value.retention_count ?? 14),
      }
      const res = await client.put('/admin/system/backups/email-schedule', payload)
      const data = res.data?.data || res.data || null
      if (data && typeof data === 'object') {
        emailSchedule.value = { ...emailSchedule.value, ...data }
      }
      toast.success('Automated backup email schedule saved')
    } catch (err) {
      const msg = err.response?.data?.message || 'Failed saving backup email schedule'
      toast.error(msg)
      console.error('Save schedule error:', err)
    } finally {
      savingSchedule.value = false
    }
  }

  const sendBackupEmailNow = async (filename = null) => {
    if (filename) {
      emailingFilename.value = filename
    } else {
      emailingBackup.value = true
    }
    try {
      const payload = {
        cadence: 'manual',
        recipient: emailSchedule.value.recipient || null,
      }
      if (filename) {
        payload.filename = filename
      }
      const res = await client.post('/admin/system/backups/email-now', payload)
      const data = res.data?.data || res.data || {}
      toast.success(`Encrypted backup emailed to ${data.recipient || 'Super Admin inbox'}`)
      await Promise.all([fetchBackups(true), fetchEmailSchedule()])
      return data
    } catch (err) {
      const msg = err.response?.data?.message || err.response?.data?.error || 'Failed to email backup archive'
      toast.error(msg)
      await fetchEmailSchedule()
      console.error('Email backup error:', err)
      return null
    } finally {
      emailingBackup.value = false
      emailingFilename.value = null
    }
  }

  // ── Create Backup ──
  const createBackup = async () => {
    creating.value = true
    const loadingToastId =
      typeof toast.loading === 'function'
        ? toast.loading({
            category: 'backup',
            message: 'Generating encrypted database snapshot...',
            loadingLabel: 'Backing up...',
          })
        : null
    try {
      const res = await client.post('/admin/system/backups', {})
      const data = res.data?.data || res.data || {}
      if (!data.filename) {
        throw new Error('The backup service did not return the generated snapshot filename.')
      }

      const extension = data.filename.split('.').pop().toLowerCase()
      backups.value = [
        {
          ...data,
          extension,
          is_valid: ['sql', 'sqlite', 'gz', 'enc'].includes(extension),
        },
        ...backups.value.filter((backup) => backup.filename !== data.filename),
      ]
      totalCount.value = Math.max(totalCount.value, backups.value.length)

      if (loadingToastId && typeof toast.update === 'function') {
        toast.update(loadingToastId, {
          type: 'success',
          category: 'backup',
          title: 'Backup complete',
          message: `Database snapshot created: ${data.filename}`,
        })
      } else {
        toast.success(`Database snapshot created: ${data.filename}`)
      }
      showCreateModal.value = false
      await fetchBackups(true)
    } catch (err) {
      const responseData = err.response?.data
      const msg = responseData?.message
        || responseData?.error?.message
        || (err.request ? 'Could not reach the backup service. Check the API connection and try again.' : err.message)
        || 'Snapshot generation failed'
      if (loadingToastId && typeof toast.update === 'function') {
        toast.update(loadingToastId, {
          type: 'error',
          category: 'backup',
          title: 'Backup failed',
          message: msg,
          retryLabel: 'Try again',
          onRetry: () => {
            createBackup()
          },
        })
      } else {
        toast.error(msg)
      }
      console.error('Create backup error:', err)
    } finally {
      creating.value = false
    }
  }

  // ── Restore Backup ──
  const openRestoreModal = (backup) => {
    selectedBackup.value = backup
    showRestoreModal.value = true
  }

  const closeRestoreModal = () => {
    showRestoreModal.value = false
    selectedBackup.value = null
  }

  const executeRestore = async () => {
    if (!selectedBackup.value) return
    restoring.value = true
    try {
      await client.post('/admin/system/backups/restore', {
        filename: selectedBackup.value.filename,
        confirm: true,
      })
      toast.success(`Database successfully restored from: ${selectedBackup.value.filename}`)
      closeRestoreModal()
      await fetchBackups(true)
    } catch (err) {
      const msg = err.response?.data?.message || 'Database restoration failed'
      toast.error(msg)
      console.error('Restore error:', err)
    } finally {
      restoring.value = false
    }
  }

  // ── Download Backup ──
  const downloadBackup = async (filename) => {
    try {
      toast.info(`Preparing download: ${filename}…`)
      const res = await client.get(`/admin/system/backups/${encodeURIComponent(filename)}/download`, {
        responseType: 'blob',
      })
      const blob = new Blob([res.data])
      const url = window.URL.createObjectURL(blob)
      const link = document.createElement('a')
      link.href = url
      link.download = filename
      document.body.appendChild(link)
      link.click()
      document.body.removeChild(link)
      window.URL.revokeObjectURL(url)
      toast.success(`Snapshot downloaded: ${filename}`)
    } catch (err) {
      toast.error('Snapshot download failed')
      console.error('Download error:', err)
    }
  }

  // ── Upload Backup ──
  const handleFileSelect = (file) => {
    uploadFile.value = file
  }

  const executeUpload = async () => {
    if (!uploadFile.value) {
      toast.error('Please select a valid backup archive (.sql, .sqlite, .gz, .enc)')
      return
    }
    uploading.value = true
    try {
      const formData = new FormData()
      formData.append('backup_file', uploadFile.value)
      await client.post('/admin/system/backups/upload', formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })
      toast.success('Backup archive uploaded and verified')
      showUploadModal.value = false
      uploadFile.value = null
      await fetchBackups(true)
    } catch (err) {
      const msg = err.response?.data?.message || 'Snapshot upload failed'
      toast.error(msg)
      console.error('Upload error:', err)
    } finally {
      uploading.value = false
    }
  }

  // ── Delete Backup ──
  const deleteBackup = async (filename) => {
    if (!confirm(`Permanently purge snapshot "${filename}"? This action cannot be reversed.`)) return
    deleting.value[filename] = true
    try {
      await client.delete(`/admin/system/backups/${encodeURIComponent(filename)}`)
      toast.success(`Purged snapshot: ${filename}`)
      await fetchBackups(true)
    } catch (err) {
      toast.error('Snapshot deletion failed')
      console.error('Delete error:', err)
    } finally {
      delete deleting.value[filename]
    }
  }

  // ── Computed Filtered Backups ──
  const filteredBackups = computed(() => {
    let list = backups.value || []
    if (searchQuery.value.trim()) {
      const q = searchQuery.value.trim().toLowerCase()
      list = list.filter(b => b.filename.toLowerCase().includes(q))
    }
    if (extensionFilter.value) {
      list = list.filter(b => (b.extension || '').toLowerCase() === extensionFilter.value.toLowerCase())
    }
    return list
  })

  // ── Computed Metrics Summary ──
  const summary = computed(() => {
    const list = backups.value || []
    const totalBytes = list.reduce((sum, b) => sum + (b.size_bytes || 0), 0)
    const totalMb = (totalBytes / (1024 * 1024)).toFixed(2)
    const validCount = list.filter(b => b.is_valid).length
    const latest = list.length > 0 ? list[0].created_at : null

    return {
      total: totalCount.value,
      valid: validCount,
      totalSize: totalBytes > 0 ? `${totalMb} MB` : '0 MB',
      latestTime: latest,
    }
  })

  // ── Helpers ──
  const formatTime = (iso) => iso ? new Date(iso).toLocaleString('en-US', { dateStyle: 'medium', timeStyle: 'short' }) : '—'

  const extColor = (ext) => {
    const map = {
      sql: 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-500/10 dark:text-blue-400 dark:border-blue-500/20',
      sqlite: 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-500/10 dark:text-purple-400 dark:border-purple-500/20',
      gz: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-500/10 dark:text-amber-400 dark:border-amber-500/20',
      enc: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-400 dark:border-emerald-500/20',
    }
    return map[ext] || 'bg-zinc-100 text-zinc-700 border-zinc-200 dark:bg-zinc-500/10 dark:text-zinc-400 dark:border-zinc-500/20'
  }

  onMounted(() => Promise.all([fetchBackups(true), fetchEmailSchedule()]))

  return {
    backups,
    loading,
    totalCount,
    searchQuery,
    extensionFilter,
    filteredBackups,
    summary,
    creating,
    restoring,
    uploading,
    deleting,
    loadingSchedule,
    savingSchedule,
    emailingBackup,
    emailingFilename,
    emailSchedule,
    showCreateModal,
    showRestoreModal,
    showUploadModal,
    selectedBackup,
    uploadFile,
    fetchBackups,
    fetchEmailSchedule,
    saveEmailSchedule,
    sendBackupEmailNow,
    createBackup,
    openRestoreModal,
    closeRestoreModal,
    executeRestore,
    downloadBackup,
    handleFileSelect,
    executeUpload,
    deleteBackup,
    formatTime,
    extColor,
  }
}
