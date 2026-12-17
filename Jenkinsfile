// Pipeline RuangKita (K10): Checkout -> Test -> Build Image -> Push Image -> Deploy -> Smoke Test
// Tantangan K10: catat tag yang sedang berjalan sebelum deploy; bila Smoke Test gagal,
// blok post { failure } otomatis men-deploy ulang tag sebelumnya (rollback).
// Untuk agent Windows, ganti 'sh' dengan 'bat' dan sesuaikan sintaks shell-nya.
pipeline {
    agent any

    triggers { githubPush() }   // dipicu webhook GitHub (payload URL Ngrok + /github-webhook/)

    parameters {
        booleanParam(name: 'SIMULASI_GAGAL', defaultValue: false,
            description: 'Centang untuk merilis versi yang membuat /health gagal (demo rollback K10)')
    }

    environment {
        DOCKERHUB_USER = 'ISI_USERNAME_DOCKERHUB'          // <-- ganti (huruf kecil)
        IMAGE = "${DOCKERHUB_USER}/ruangkita"
        TAG   = "${env.BUILD_NUMBER}"
    }

    options { timestamps() }

    stages {
        stage('Checkout') {
            steps {
                checkout scm
                sh 'rm -f .previous_tag .deploy_started'
            }
        }

        stage('Test') {
            // Test dijalankan di dalam container (stage "test" di Dockerfile).
            // Jika ada test gagal, build image gagal dan pipeline berhenti di sini.
            steps { sh 'docker build --target test -t $IMAGE:test .' }
        }

        stage('Build Image') {
            steps { sh 'docker build -t $IMAGE:$TAG -t $IMAGE:latest .' }
        }

        stage('Push Image') {
            steps {
                withCredentials([usernamePassword(credentialsId: 'dockerhub-credentials',
                        usernameVariable: 'DH_USER', passwordVariable: 'DH_PASS')]) {
                    sh 'echo "$DH_PASS" | docker login -u "$DH_USER" --password-stdin'
                    sh 'docker push $IMAGE:$TAG && docker push $IMAGE:latest'
                }
            }
        }

        stage('Deploy') {
            steps {
                // .env disimpan sebagai "Secret file" di Jenkins Credentials (ID: ruangkita-env)
                withCredentials([file(credentialsId: 'ruangkita-env', variable: 'ENV_FILE')]) {
                    sh '''
                        cp "$ENV_FILE" .env

                        # K10: catat tag image yang sedang berjalan sebelum deploy
                        if docker inspect ruangkita_app >/dev/null 2>&1; then
                            CURRENT=$(docker inspect --format '{{.Config.Image}}' ruangkita_app)
                            echo "${CURRENT##*:}" > .previous_tag
                            echo "Tag sebelumnya: $(cat .previous_tag)"
                        else
                            echo "Belum ada versi sebelumnya (deploy pertama)"
                        fi
                        touch .deploy_started

                        export APP_TAG=$TAG
                        export FORCE_HEALTH_FAIL=$SIMULASI_GAGAL
                        docker compose pull app
                        docker compose up -d
                    '''
                }
            }
        }

        stage('Smoke Test') {
            steps { sh 'sh scripts/smoke.sh' }
        }
    }

    post {
        success {
            echo "Pipeline SUKSES: ${env.IMAGE}:${env.TAG} ter-deploy dan /health = 200"
        }
        failure {
            echo 'Pipeline GAGAL: cek stage yang berwarna merah di Stage View'
            // K10: rollback otomatis bila kegagalan terjadi SETELAH deploy dimulai
            sh '''
                if [ -f .deploy_started ] && [ -s .previous_tag ]; then
                    PREV=$(cat .previous_tag)
                    echo "ROLLBACK: men-deploy ulang tag sebelumnya ($PREV)"
                    export APP_TAG=$PREV
                    export FORCE_HEALTH_FAIL=false
                    docker compose up -d
                    echo "Rollback selesai. Aplikasi kembali ke versi $PREV"
                else
                    echo "Tidak ada rollback (gagal sebelum deploy atau belum ada versi sebelumnya)"
                fi
            '''
        }
        always {
            sh 'docker logout || true'
        }
    }
}
