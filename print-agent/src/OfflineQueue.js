const fs = require('fs');
const path = require('path');
const logger = require('./Logger');

class OfflineQueue {
  constructor() {
    const queueDir = process.env.APPDATA 
      ? path.join(process.env.APPDATA, 'foodscan-print-agent')
      : path.join(__dirname, '..');

    if (!fs.existsSync(queueDir)) {
      fs.mkdirSync(queueDir, { recursive: true });
    }

    this.queueFile = path.join(queueDir, 'queue.json');
    this.jobs = this.load();
  }

  load() {
    try {
      if (fs.existsSync(this.queueFile)) {
        const data = fs.readFileSync(this.queueFile, 'utf8');
        return JSON.parse(data);
      }
    } catch (e) {
      logger.error('Failed to load offline queue:', e.message);
    }
    return [];
  }

  save() {
    try {
      fs.writeFileSync(this.queueFile, JSON.stringify(this.jobs, null, 2), 'utf8');
    } catch (e) {
      logger.error('Failed to save offline queue:', e.message);
    }
  }

  enqueue(job) {
    // Prevent duplicate entries of the same job ID
    if (this.jobs.some(j => j.id === job.id)) {
      return;
    }

    logger.warn(`Job ID ${job.id} failed, saving to offline queue.`);
    this.jobs.push({
      ...job,
      enqueued_at: new Date().toISOString(),
      attempts: (job.attempts || 0) + 1
    });
    this.save();
  }

  dequeue() {
    if (this.jobs.length === 0) return null;
    const job = this.jobs.shift();
    this.save();
    return job;
  }

  peek() {
    return this.jobs.length > 0 ? this.jobs[0] : null;
  }

  length() {
    return this.jobs.length;
  }

  remove(jobId) {
    this.jobs = this.jobs.filter(j => j.id !== jobId);
    this.save();
  }
}

module.exports = new OfflineQueue();
