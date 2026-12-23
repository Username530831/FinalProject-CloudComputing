pipeline {
    agent any

    options {
        skipDefaultCheckout(true)
        disableConcurrentBuilds()
    }

    environment {
        IMAGE_NAME = 'admininstagram/pendekinapp'
        APP_URL_LOCAL = 'http://127.0.0.1:8000'
    }

    stages {
        stage('Checkout') {
            steps {
                checkout scm
                bat 'git log -n 1 --oneline'
            }
        }

        stage('Test') {
            steps {
                bat 'docker build --target tester -t pendekin:tester-%BUILD_NUMBER% .'
            }
        }

        stage('Build Image') {
            steps {
                bat 'docker build --target runtime -t %IMAGE_NAME%:%BUILD_NUMBER% -t %IMAGE_NAME%:latest .'
            }
        }

        stage('Push Image') {
            steps {
                withCredentials([usernamePassword(
                    credentialsId: 'dockerhub-credentials',
                    usernameVariable: 'DOCKER_USER',
                    passwordVariable: 'DOCKER_PASS'
                )]) {
                    bat '''
                        @echo off
                        powershell -NoProfile -Command "$env:DOCKER_PASS | docker login -u $env:DOCKER_USER --password-stdin"
                        if errorlevel 1 exit /b 1
                        docker push %IMAGE_NAME%:%BUILD_NUMBER%
                        if errorlevel 1 exit /b 1
                        docker push %IMAGE_NAME%:latest
                        if errorlevel 1 exit /b 1
                    '''
                }
            }
        }

        stage('Deploy') {
            steps {
                withCredentials([file(credentialsId: 'pendekin-env', variable: 'ENV_FILE')]) {
                    bat '''
                        @echo off
                        set "IMAGE_TAG=%BUILD_NUMBER%"
                        docker compose -f compose.yaml --env-file "%ENV_FILE%" up -d --no-build --remove-orphans
                        if errorlevel 1 exit /b 1
                        docker compose -f compose.yaml --env-file "%ENV_FILE%" ps
                    '''
                }
            }
        }

        stage('Smoke Test') {
            steps {
                bat '''
                    @echo off
                    setlocal enabledelayedexpansion
                    set "OK=0"
                    for /L %%i in (1,1,20) do (
                        if "!OK!"=="0" (
                            curl.exe -fsS %APP_URL_LOCAL%/health >nul 2>&1
                            if !errorlevel! equ 0 (
                                set "OK=1"
                            ) else (
                                echo Menunggu /health [%%i/20]...
                                ping -n 4 127.0.0.1 >nul
                            )
                        )
                    )
                    if "!OK!" neq "1" (
                        echo Smoke Test GAGAL: /health tidak mengembalikan 200.
                        exit /b 1
                    )
                    echo === Response /health ===
                    curl.exe -fsS %APP_URL_LOCAL%/health
                    echo.
                    powershell -NoProfile -Command "$h = Invoke-RestMethod '%APP_URL_LOCAL%/health'; if ($h.status -ne 'ok' -or $h.database -ne 'connected' -or $h.cache -ne 'connected') { exit 1 }"
                    if errorlevel 1 exit /b 1
                    for /f %%c in ('curl.exe -s -o NUL -w "%%{http_code}" --max-redirs 0 %APP_URL_LOCAL%/umkm01') do set "CODE_UMKM=%%c"
                    echo /umkm01 HTTP status: !CODE_UMKM!
                    if not "!CODE_UMKM!"=="302" exit /b 1
                    for /f %%c in ('curl.exe -s -o NUL -w "%%{http_code}" --max-redirs 0 %APP_URL_LOCAL%/promo-off') do set "CODE_OFF=%%c"
                    echo /promo-off HTTP status: !CODE_OFF!
                    if not "!CODE_OFF!"=="410" exit /b 1
                    for /f %%c in ('curl.exe -s -o NUL -w "%%{http_code}" --max-redirs 0 %APP_URL_LOCAL%/promo-expired') do set "CODE_EXP=%%c"
                    echo /promo-expired HTTP status: !CODE_EXP!
                    if not "!CODE_EXP!"=="410" exit /b 1
                    echo Smoke Test LULUS: /health 200, /umkm01 302, /promo-off 410, /promo-expired 410.
                '''
            }
        }
    }

    post {
        always {
            bat '''
                @echo off
                docker rmi -f pendekin:tester-%BUILD_NUMBER% >nul 2>&1
                docker logout >nul 2>&1
                exit /b 0
            '''
        }
        success {
            echo "Pipeline BERHASIL: ${IMAGE_NAME}:${BUILD_NUMBER} dan :latest telah di-push serta lolos Smoke Test di ${APP_URL_LOCAL}."
        }
        failure {
            echo "Pipeline GAGAL: tahap selanjutnya dihentikan. Periksa Console Output untuk detail error."
        }
    }
}