<?php
declare(strict_types=1);

final class PersonnelEditingController
{
    public function __construct(private PersonnelEditing $editing) {}
    public function handle(array $user, bool $save=false): void
    {
        if($save && !validCsrf()){http_response_code(403);echo 'Solicitud inválida.';return;}
        $raw=($save?$_POST:$_GET)['id']??null;
        if(!is_string($raw)||!preg_match('/^[1-9][0-9]{0,9}$/D',$raw)){http_response_code(400);echo 'Identificador inválido.';return;}
        $id=(int)$raw;
        $row=$this->editing->find($id);
        if(!$row){http_response_code(404);echo 'Personal no encontrado.';return;}
        if(!(int)$row['activo']){http_response_code(409);echo 'Sólo se puede editar personal activo.';return;}
        $error='';
        $errorField='';
        if($save && !isset($_POST['choose_role'])){
            try{
                $input=$_POST;
                if (isset($_POST['web_credentials']) && is_array($_POST['web_credentials'])) $input['web_credentials']=$_POST['web_credentials'];
                $this->editing->save($id,$input,(int)$user['id_usuario']);redirectTo('/personal/ficha?id='.$id);
            }
            catch(InvalidArgumentException|DomainException $e){
                http_response_code(422);
                $msg = trim($e->getMessage());
                $error = $msg !== '' ? $msg : 'Datos inválidos o DNI ya registrado. Revisá los campos.';
                $errorField = self::detectErrorField($error);
            }
            catch(UnexpectedValueException $e){
                http_response_code(409);
                $msg = trim($e->getMessage());
                $error = $msg !== '' ? $msg : 'El registro cambió o tiene asignaciones vigentes. Recargá la ficha y revisá la función.';
                $errorField = str_contains($error, 'función') ? 'funcion_operativa' : '';
            }
            catch(OutOfBoundsException){http_response_code(404);echo 'Personal no encontrado.';return;}
        }
        // Keep the persisted identity and optimistic token separate from editable draft values.
        $values=$row;
        $snapshot=PersonnelEditing::fingerprint($row);
        if($save){
            foreach(['dni','nombre','apellido','telefono_whatsapp','telefono_region','funcion_operativa','valor_hora','fecha_nacimiento','fecha_ingreso'] as $key){
                $values[$key]=is_string($_POST[$key]??null)?$_POST[$key]:'';
            }
            $snapshot=is_string($_POST['snapshot']??null)?$_POST['snapshot']:'';
        }
        $account=$row['id_usuario'] ? $this->editing->credentials($id) : null;
        $credentials=['username'=>$account['username']??'','email'=>$account['email']??''];
        if ($save && is_array($_POST['web_credentials']??null)) foreach (['username','email'] as $key) $credentials[$key]=is_string($_POST['web_credentials'][$key]??null)?$_POST['web_credentials'][$key]:'';
        if (trim($credentials['username']) === '' && PersonnelWebCredentials::eligible((string)$values['funcion_operativa'])) {
            $credentials['username'] = PersonnelWebCredentials::defaultUsername((string)$values['nombre'], (string)$values['apellido']);
        }
        renderView('personnel/edit',['row'=>$row,'values'=>$values,'snapshot'=>$snapshot,'error'=>$error,'errorField'=>$errorField,'account'=>$account,'credentials'=>$credentials]);
    }

    private static function detectErrorField(string $msg): string
    {
        return match (true) {
            str_contains($msg, 'DNI') => 'dni',
            str_contains($msg, 'Nombre') => 'nombre',
            str_contains($msg, 'Apellido') => 'apellido',
            str_contains($msg, 'WhatsApp') => 'telefono_whatsapp',
            str_contains($msg, 'valor por hora') => 'valor_hora',
            str_contains($msg, 'nacimiento') => 'fecha_nacimiento',
            str_contains($msg, 'ingreso') => 'fecha_ingreso',
            str_contains($msg, 'función') => 'funcion_operativa',
            str_contains($msg, 'usuario') => 'web_username',
            str_contains($msg, 'correo') => 'web_email',
            str_contains($msg, 'contraseña') => 'web_password',
            default => '',
        };
    }
}
