// Pipeline RuangKita: Checkout -> Test -> Build Image -> Push Image -> Deploy -> Smoke Test
// Berjalan di agent Windows (bat) maupun Linux (sh): perintah ditulis sekali lewat helper run().
// Rollback otomatis: tag yang sedang berjalan dicatat sebelum deploy; bila Smoke Test gagal,
// blok post { failure } men-deploy ulang tag sebelumnya.

def run(String cmd) {
    if (isUnix()) { sh cmd } else { bat cmd }
}

// Jalankan perintah dan kembalikan kode keluarnya (0 = sukses), tanpa menggagalkan stage.
def status(String cmd) {
    return isUnix() ? sh(script: cmd, returnStatus: true) : bat(script: "@${cmd}", returnStatus: true)
}

def output(String cmd) {
    return (isUnix() ? sh(script: cmd, returnStdout: true) : bat(script: "@${cmd}", returnStdout: true)).trim()
}

pipeline {
    agent any
    triggers { githubPush() }
    options { disableConcurrentBuilds(); timestamps() }

    parameters {
        booleanParam(name: 'SIMULASI_GAGAL', defaultValue: false,
            description: 'Centang untuk merilis versi yang membuat /health gagal (demo rollback)')
    }

    environment {
        // Username Docker Hub harus HURUF KECIL, kalau tidak "docker build -t" langsung gagal.
        DOCKERHUB_USER  = 'neshaolivia'
        IMAGE           = "${DOCKERHUB_USER}/ruangkita"
        TAG             = "${env.BUILD_NUMBER}"
        // ID credential di Jenkins (Manage Jenkins > Credentials)
        ENV_CRED_ID     = 'ruangkita-env-file'        // Secret file berisi isi .env produksi
        DOCKER_CRED_ID  = 'dockerhub-credentials'     // Username + Access Token Docker Hub
    }

    stages {
        stage('Checkout') {
            steps { checkout scm }
        }

        stage('Test') {
            // Test dijalankan di stage "test" pada Dockerfile. Test gagal = build gagal = pipeline berhenti.
            steps { script { run "docker build --platform linux/amd64 --target test -t ${IMAGE}:test ." } }
        }

        stage('Build Image') {
            steps { script { run "docker build --platform linux/amd64 -t ${IMAGE}:${TAG} -t ${IMAGE}:latest ." } }
        }

        stage('Push Image') {
            steps {
                withCredentials([usernamePassword(credentialsId: env.DOCKER_CRED_ID,
                        usernameVariable: 'DH_USER', passwordVariable: 'DH_PASS')]) {
                    script {
                        // Groovy tidak ikut menyisipkan rahasia: shell yang membaca variabel lingkungan.
                        if (isUnix()) {
                            sh 'echo "$DH_PASS" | docker login -u "$DH_USER" --password-stdin'
                        } else {
                            bat 'echo %DH_PASS%| docker login -u %DH_USER% --password-stdin'
                        }
                        run "docker push ${IMAGE}:${TAG}"
                        run "docker push ${IMAGE}:latest"
                    }
                }
            }
        }

        stage('Deploy') {
            steps {
                script {
                    // Catat tag yang sedang berjalan SEBELUM deploy (untuk rollback)
                    env.PREV_TAG = ''
                    if (status('docker inspect ruangkita_app') == 0) {
                        def img = output('docker inspect --format "{{.Config.Image}}" ruangkita_app')
                        def tag = img.tokenize(':').last()
                        if (tag != 'latest') { env.PREV_TAG = tag }
                    }
                    echo "Tag sebelumnya: '${env.PREV_TAG}'"
                    env.DEPLOY_STARTED = 'true'
                }
                withCredentials([file(credentialsId: env.ENV_CRED_ID, variable: 'ENV_FILE')]) {
                    script {
                        if (isUnix()) { sh 'cp "$ENV_FILE" .env' } else { bat 'copy /Y "%ENV_FILE%" .env' }
                    }
                }
                withEnv(["APP_TAG=${env.TAG}", "FORCE_HEALTH_FAIL=${params.SIMULASI_GAGAL}"]) {
                    script {
                        run 'docker compose pull app'
                        run 'docker compose up -d'
                    }
                }
            }
        }

        stage('Smoke Test') {
            steps {
                script {
                    // /health dipanggil dari DALAM container app, tidak bergantung jaringan Jenkins
                    def ok = false
                    for (int i = 1; i <= 10 && !ok; i++) {
                        sleep time: 6, unit: 'SECONDS'
                        ok = status('docker compose exec -T app curl -fsS -o /dev/null http://localhost/health') == 0
                        echo "Smoke test percobaan ${i}: ${ok ? 'LULUS' : 'belum siap'}"
                    }
                    if (!ok) { error('Smoke test GAGAL: /health tidak mengembalikan 200') }
                }
            }
        }
    }

    post {
        success { echo "Pipeline SUKSES: ${env.IMAGE}:${env.TAG} berjalan dan /health = 200" }
        failure {
            script {
                if (env.DEPLOY_STARTED == 'true' && env.PREV_TAG) {
                    echo "ROLLBACK: men-deploy ulang tag ${env.PREV_TAG}"
                    withEnv(["APP_TAG=${env.PREV_TAG}", 'FORCE_HEALTH_FAIL=false']) {
                        run 'docker compose up -d'
                    }
                } else {
                    echo 'Tidak ada rollback (gagal sebelum deploy, atau belum ada versi sebelumnya).'
                }
            }
        }
        always { script { status('docker logout') } }
    }
}